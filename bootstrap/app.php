<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'user' => \App\Http\Middleware\EnsureUserIsPelapor::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->routeIs('validasi.vote')) {
                $request->headers->set('referer', route('validasi'));
            } elseif ($request->routeIs('lapor.store')) {
                $request->headers->set('referer', route('lapor'));
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->hasSession()) {
                if ($request->routeIs('validasi.vote')) {
                    $request->session()->put('url.intended', route('validasi'));
                } elseif ($request->routeIs('lapor', 'lapor.store')) {
                    $request->session()->put('url.intended', route('lapor'));
                }
            }

            return null;
        });
    })->create();
