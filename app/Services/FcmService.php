<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\User;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FcmService
{
    private const MESSAGING_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';
    private const TOKEN_CACHE_KEY = 'fcm_oauth_access_token';

    /**
     * Check whether Firebase credentials and project ID are available.
     */
    public function isConfigured(): bool
    {
        return $this->resolveProjectId() !== null && $this->resolveCredentialsPath() !== null;
    }

    /**
     * Send a push notification to a single FCM device token.
     *
     * @param  array<string, mixed>  $data
     * @return array{success: bool, message_id?: string, error?: string, status?: int}
     */
    public function sendToToken(string $token, string $title, string $body, array $data = []): array
    {
        return $this->sendMessage([
            'token' => $token,
            'notification' => [
                'title' => $title,
                'body' => $body,
            ],
            'data' => $this->stringifyData($data),
            'android' => [
                'priority' => 'high',
                'notification' => [
                    'sound' => 'default',
                ],
            ],
            'apns' => [
                'payload' => [
                    'aps' => [
                        'sound' => 'default',
                    ],
                ],
            ],
        ], $token);
    }

    /**
     * Send a push notification to all registered devices of a user.
     *
     * @param  array<string, mixed>  $data
     * @return array{success: bool, sent: int, failed: int, results: array<int, array<string, mixed>>}
     */
    public function sendToUser(User|int $user, string $title, string $body, array $data = []): array
    {
        $userId = $user instanceof User ? $user->id : $user;
        $tokens = DeviceToken::where('user_id', $userId)->pluck('token')->all();

        return $this->sendToTokens($tokens, $title, $body, $data);
    }

    /**
     * Send a push notification to multiple users' registered devices.
     *
     * @param  iterable<int>  $userIds
     * @param  array<string, mixed>  $data
     * @return array{success: bool, sent: int, failed: int, results: array<int, array<string, mixed>>}
     */
    public function sendToUsers(iterable $userIds, string $title, string $body, array $data = []): array
    {
        $ids = collect($userIds)->filter()->unique()->values()->all();
        if (empty($ids)) {
            return ['success' => true, 'sent' => 0, 'failed' => 0, 'results' => []];
        }

        $tokens = DeviceToken::whereIn('user_id', $ids)->pluck('token')->all();

        return $this->sendToTokens($tokens, $title, $body, $data);
    }

    /**
     * Send a push notification to an FCM topic (e.g. 'all_staff', 'branch_1').
     *
     * @param  array<string, mixed>  $data
     * @return array{success: bool, message_id?: string, error?: string, status?: int}
     */
    public function sendToTopic(string $topic, string $title, string $body, array $data = []): array
    {
        return $this->sendMessage([
            'topic' => $topic,
            'notification' => [
                'title' => $title,
                'body' => $body,
            ],
            'data' => $this->stringifyData($data),
            'android' => [
                'priority' => 'high',
                'notification' => [
                    'sound' => 'default',
                ],
            ],
            'apns' => [
                'payload' => [
                    'aps' => [
                        'sound' => 'default',
                    ],
                ],
            ],
        ]);
    }

    /**
     * Send a push notification to an array of FCM tokens.
     *
     * @param  array<int, string>  $tokens
     * @param  array<string, mixed>  $data
     * @return array{success: bool, sent: int, failed: int, results: array<int, array<string, mixed>>}
     */
    public function sendToTokens(array $tokens, string $title, string $body, array $data = []): array
    {
        $sent = 0;
        $failed = 0;
        $results = [];

        foreach (array_values(array_unique(array_filter($tokens))) as $token) {
            $result = $this->sendToToken($token, $title, $body, $data);
            $results[] = $result;

            if ($result['success']) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return [
            'success' => $failed === 0,
            'sent' => $sent,
            'failed' => $failed,
            'results' => $results,
        ];
    }

    /**
     * Dispatch the HTTP v1 request to FCM.
     *
     * @param  array<string, mixed>  $message
     * @return array{success: bool, message_id?: string, error?: string, status?: int}
     */
    protected function sendMessage(array $message, ?string $tokenForCleanup = null): array
    {
        $projectId = $this->resolveProjectId();
        if (! $projectId) {
            return ['success' => false, 'error' => 'FIREBASE_PROJECT_ID is not configured.'];
        }

        try {
            $accessToken = $this->getAccessToken();
        } catch (Throwable $e) {
            Log::error('FCM access token error: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }

        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(15)
            ->post($url, ['message' => $message]);

        if ($response->successful()) {
            if ($tokenForCleanup) {
                DeviceToken::where('token', $tokenForCleanup)->update(['last_used_at' => now()]);
            }

            return [
                'success' => true,
                'message_id' => $response->json('name'),
            ];
        }

        $status = $response->status();
        $errorBody = $response->json('error');
        $errorMessage = is_array($errorBody)
            ? ($errorBody['message'] ?? $response->body())
            : $response->body();

        // Remove unregistered/invalid tokens so we don't keep retrying dead devices.
        if ($tokenForCleanup && $this->isUnregisteredError($status, $errorBody)) {
            DeviceToken::where('token', $tokenForCleanup)->delete();
        }

        Log::warning('FCM send failed', [
            'status' => $status,
            'error' => $errorMessage,
        ]);

        return [
            'success' => false,
            'status' => $status,
            'error' => $errorMessage,
        ];
    }

    /**
     * Fetch and cache a Google OAuth2 access token for FCM HTTP v1.
     */
    protected function getAccessToken(): string
    {
        $credentialsPath = $this->resolveCredentialsPath();
        if (! $credentialsPath) {
            throw new \RuntimeException('Firebase service account JSON file not found. Set FIREBASE_CREDENTIALS in .env.');
        }

        return Cache::remember(self::TOKEN_CACHE_KEY, now()->addMinutes(50), function () use ($credentialsPath) {
            $credentials = new ServiceAccountCredentials(self::MESSAGING_SCOPE, $credentialsPath);
            $tokenData = $credentials->fetchAuthToken();

            if (empty($tokenData['access_token'])) {
                throw new \RuntimeException('Failed to fetch Firebase OAuth2 access token.');
            }

            return $tokenData['access_token'];
        });
    }

    protected function resolveCredentialsPath(): ?string
    {
        $configured = config('services.fcm.credentials');
        if (! is_string($configured) || trim($configured) === '') {
            return null;
        }

        $path = str_starts_with($configured, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:[\\\\\/]/', $configured)
            ? $configured
            : base_path($configured);

        return is_file($path) && is_readable($path) ? $path : null;
    }

    protected function resolveProjectId(): ?string
    {
        $projectId = config('services.fcm.project_id');
        if (is_string($projectId) && trim($projectId) !== '') {
            return trim($projectId);
        }

        $credentialsPath = $this->resolveCredentialsPath();
        if (! $credentialsPath) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($credentialsPath), true);

        return is_array($decoded) && ! empty($decoded['project_id'])
            ? (string) $decoded['project_id']
            : null;
    }

    /**
     * FCM HTTP v1 requires all values in `data` to be strings.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    protected function stringifyData(array $data): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            if (is_null($value)) {
                continue;
            }
            $result[(string) $key] = is_scalar($value)
                ? (string) $value
                : (string) json_encode($value);
        }

        return $result;
    }

    protected function isUnregisteredError(int $status, mixed $errorBody): bool
    {
        if ($status === 404) {
            return true;
        }

        if (! is_array($errorBody)) {
            return false;
        }

        $details = $errorBody['details'] ?? [];
        foreach ($details as $detail) {
            if (($detail['errorCode'] ?? null) === 'UNREGISTERED') {
                return true;
            }
        }

        return false;
    }
}
