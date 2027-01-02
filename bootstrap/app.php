<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'role' => \App\Http\Middleware\CheckRole::class,
            'hrm.unlock' => \App\Http\Middleware\EnsureHrmUnlocked::class,
        ]);
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureActiveUser::class);
        $middleware->appendToGroup('api', \App\Http\Middleware\EnsureActiveUser::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $handleExpired = function (\Illuminate\Http\Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Page expired. Please refresh and try again.',
                ], 419);
            }

            $user = $request->user();
            if ($user) {
                $isAdmin = $user->hasAnyRole(['super-admin', 'admin']);
                $target = $isAdmin ? url('/dashboard') : url('/portal/dashboard');
                return redirect()->to($target)->with('info', 'Session refreshed. Please try again.');
            }

            return redirect()->route('login')->with('info', 'Your session expired. Please sign in again.');
        };

        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) use ($handleExpired) {
            return $handleExpired($request);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) use ($handleExpired) {
            if ($e->getStatusCode() === 419) {
                return $handleExpired($request);
            }
            return null;
        });
    })->create();
