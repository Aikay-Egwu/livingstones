<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Reject requests whose Host header is not the application domain.
        // Trusted reverse proxies are configured in config/trustedproxy.php.
        $middleware->trustHosts();

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // Stripe signs its own webhook payloads, and mail clients post
        // unsubscribe one-clicks without a token, so CSRF does not apply.
        $middleware->validateCsrfTokens(except: ['stripe/webhook', 'newsletter/unsubscribe/*']);

        // Signed-out students are sent to the student login, everyone else to
        // the standard Fortify login screen.
        $middleware->redirectGuestsTo(fn (Request $request): string => $request->is('student', 'student/*')
            ? route('student.login')
            : route('login'));

        // Already-signed-in students skip the login and land on their dashboard.
        $middleware->redirectUsersTo(fn (Request $request): string => $request->is('student', 'student/*')
            ? route('student.dashboard')
            : '/dashboard');

        $middleware->web(append: [
            EnsureAccountIsActive::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
