<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureHrmUnlocked;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

class HrmUnlockController extends Controller
{
    public const HRM_PASSWORD = 'Gurugroup';

    public function unlockWeb(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        if ($user->hasRole('super-admin')) {
            return redirect()->route('hrm.dashboard');
        }

        $throttleKey = 'hrm-unlock|' . $user->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()
                ->with('hrm_unlock_error', "Too many attempts. Please wait {$seconds} seconds.")
                ->with('show_hrm_unlock_modal', true);
        }

        $request->validate([
            'hrm_password' => ['required', 'string'],
        ]);

        $entered = (string) $request->input('hrm_password');
        if (! hash_equals(self::HRM_PASSWORD, $entered)) {
            RateLimiter::hit($throttleKey, 60);
            return back()
                ->with('hrm_unlock_error', 'Incorrect HRM password. Please try again.')
                ->with('show_hrm_unlock_modal', true)
                ->with('hrm_intended_url_keep', $request->input('intended_url'));
        }

        RateLimiter::clear($throttleKey);
        $request->session()->put('hrm_unlocked', true);

        AuditLogger::log('hrm_unlocked', 'hrm_access', $user->id, null, [
            'ip' => $request->ip(),
            'user' => $user->name,
        ]);

        $intended = $request->input('intended_url') ?: $request->session()->pull('hrm_intended_url');
        if (is_string($intended) && str_starts_with($intended, url('/'))) {
            return redirect()->to($intended);
        }

        return redirect()->route('hrm.dashboard');
    }

    public function unlockApi(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if ($user->hasRole('super-admin')) {
            return response()->json(['success' => true, 'message' => 'Super Admin has direct HRM access.', 'data' => ['unlocked' => true]]);
        }

        $throttleKey = 'hrm-unlock-api|' . $user->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return response()->json([
                'success' => false,
                'message' => "Too many attempts. Please wait {$seconds} seconds.",
            ], 429);
        }

        $request->validate([
            'hrm_password' => ['required', 'string'],
        ]);

        $entered = (string) $request->input('hrm_password');
        if (! hash_equals(self::HRM_PASSWORD, $entered)) {
            RateLimiter::hit($throttleKey, 60);
            return response()->json([
                'success' => false,
                'message' => 'Incorrect HRM password.',
                'data' => ['requires_hrm_password' => true],
            ], 403);
        }

        RateLimiter::clear($throttleKey);
        $tokenId = $user->currentAccessToken()?->id;
        Cache::put(EnsureHrmUnlocked::apiUnlockCacheKey($user->id, $tokenId), true, now()->addHours(12));

        AuditLogger::log('hrm_unlocked', 'hrm_access', $user->id, null, [
            'ip' => $request->ip(),
            'user' => $user->name,
            'channel' => 'api',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'HRM unlocked successfully.',
            'data' => ['unlocked' => true],
        ]);
    }
}
