<?php

namespace App\Http\Controllers\Api;

use App\Models\DeviceToken;
use App\Services\FcmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FcmController extends BaseApiController
{
    public function __construct(protected FcmService $fcm)
    {
    }

    /**
     * Register or refresh the authenticated user's Flutter FCM device token.
     */
    public function registerToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:500'],
            'platform' => ['nullable', 'string', 'in:android,ios,web'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $device = DeviceToken::updateOrCreate(
            ['token' => $validated['token']],
            [
                'user_id' => $request->user()->id,
                'platform' => $validated['platform'] ?? 'android',
                'device_name' => $validated['device_name'] ?? $request->header('User-Agent'),
                'last_used_at' => now(),
            ]
        );

        return $this->successResponse([
            'id' => $device->id,
            'platform' => $device->platform,
            'device_name' => $device->device_name,
        ], 'FCM token registered successfully');
    }

    /**
     * Remove a device token (e.g. on logout or disabling notifications).
     */
    public function removeToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:500'],
        ]);

        $deleted = DeviceToken::where('user_id', $request->user()->id)
            ->where('token', $validated['token'])
            ->delete();

        return $this->successResponse([
            'removed' => $deleted > 0,
        ], 'FCM token removed successfully');
    }

    /**
     * List all registered FCM devices for the authenticated user.
     */
    public function devices(Request $request): JsonResponse
    {
        $devices = DeviceToken::where('user_id', $request->user()->id)
            ->orderByDesc('last_used_at')
            ->get(['id', 'platform', 'device_name', 'last_used_at', 'created_at']);

        return $this->successResponse($devices, 'Registered devices loaded');
    }

    /**
     * Send a test notification to the authenticated user's own registered devices.
     */
    public function sendTest(Request $request): JsonResponse
    {
        if (! $this->fcm->isConfigured()) {
            return $this->errorResponse(
                'Firebase credentials are not configured. Place your service account JSON at storage/app/firebase-credentials.json and set FIREBASE_PROJECT_ID in .env.',
                503
            );
        }

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:150'],
            'body' => ['nullable', 'string', 'max:500'],
            'data' => ['nullable', 'array'],
        ]);

        $result = $this->fcm->sendToUser(
            $request->user(),
            $validated['title'] ?? 'CRM Test Notification',
            $validated['body'] ?? 'FCM push notifications are working!',
            $validated['data'] ?? ['type' => 'test']
        );

        if ($result['sent'] === 0 && $result['failed'] === 0) {
            return $this->errorResponse('No registered FCM device tokens found for this user.', 404);
        }

        return $this->successResponse($result, 'Test notification processed');
    }

    /**
     * Send a push notification to a user, list of users, specific token, or topic (Admin only).
     */
    public function send(Request $request): JsonResponse
    {
        if (! $this->fcm->isConfigured()) {
            return $this->errorResponse(
                'Firebase credentials are not configured. Place your service account JSON at storage/app/firebase-credentials.json and set FIREBASE_PROJECT_ID in .env.',
                503
            );
        }

        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'token' => ['nullable', 'string', 'max:500'],
            'topic' => ['nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:1000'],
            'data' => ['nullable', 'array'],
        ]);

        $data = $validated['data'] ?? [];
        $title = $validated['title'];
        $body = $validated['body'];

        if (! empty($validated['token'])) {
            $result = $this->fcm->sendToToken($validated['token'], $title, $body, $data);
        } elseif (! empty($validated['topic'])) {
            $result = $this->fcm->sendToTopic($validated['topic'], $title, $body, $data);
        } elseif (! empty($validated['user_id'])) {
            $result = $this->fcm->sendToUser((int) $validated['user_id'], $title, $body, $data);
        } elseif (! empty($validated['user_ids'])) {
            $result = $this->fcm->sendToUsers($validated['user_ids'], $title, $body, $data);
        } else {
            return $this->errorResponse('Provide at least one target: user_id, user_ids, token, or topic.', 422);
        }

        return $this->successResponse($result, 'Push notification dispatched');
    }
}
