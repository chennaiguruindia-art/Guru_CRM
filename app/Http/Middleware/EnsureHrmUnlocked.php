<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class EnsureHrmUnlocked
{
    public const HRM_PREFIXES = [
        'hrm',
        'hrm/*',
        'employees',
        'employees/*',
        'old-employees',
        'attendance',
        'attendance/*',
        'api/v1/hrm/*',
        'api/v1/employees',
        'api/v1/employees/*',
        'api/v1/attendance',
        'api/v1/attendance/*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        // Super Admin always has direct access without HRM password
        if ($user->hasRole('super-admin')) {
            return $next($request);
        }

        // API / Sanctum token check
        if ($request->expectsJson() || $request->is('api/*')) {
            $tokenId = $user->currentAccessToken()?->id;
            $cacheKey = self::apiUnlockCacheKey($user->id, $tokenId);

            if (Cache::get($cacheKey) === true) {
                return $next($request);
            }

            return response()->json([
                'success' => false,
                'message' => 'HRM access is locked. Please enter the HRM password.',
                'data' => [
                    'requires_hrm_password' => true,
                ],
            ], 403);
        }

        // Web session check
        if ($request->session()->get('hrm_unlocked') === true) {
            return $next($request);
        }

        if ($request->isMethod('get')) {
            $request->session()->put('hrm_intended_url', $request->fullUrl());
        }

        return redirect()
            ->route('dashboard')
            ->with('show_hrm_unlock_modal', true);
    }

    public static function apiUnlockCacheKey(int $userId, ?int $tokenId): string
    {
        return 'hrm_api_unlocked_' . $userId . '_' . ($tokenId ?? 'session');
    }
}
