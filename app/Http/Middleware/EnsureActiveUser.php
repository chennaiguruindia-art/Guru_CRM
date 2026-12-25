<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ((method_exists($user, 'trashed') && $user->trashed()) || $user->status !== 'active')) {
            if ($request->expectsJson() || $request->is('api/*')) {
                $user->currentAccessToken()?->delete();

                return response()->json([
                    'success' => false,
                    'message' => 'Your account has been disabled. Please contact your administrator.',
                ], 403);
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'phone' => 'Your account has been disabled. Please contact your administrator.',
            ]);
        }

        if (! $request->expectsJson() && ! $request->is('api/*') && $request->isMethod('get')) {
            if ($request->session()->get('hrm_unlocked') === true
                && ! $request->is('hrm', 'hrm/*', 'employees', 'employees/*', 'old-employees', 'attendance', 'attendance/*', 'attendance-selfies/*')) {
                $request->session()->forget('hrm_unlocked');
            }
        }

        return $next($request);
    }
}
