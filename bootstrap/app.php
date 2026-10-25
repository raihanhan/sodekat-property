<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetSecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance']);

        // The only login is the Filament admin panel.
        $middleware->redirectGuestsTo('/admin/login');

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->append(SetSecurityHeaders::class);

        // Outside local development and tests, only requests for the APP_URL host
        // (and its subdomains) are accepted, so forged Host headers are rejected.
        $middleware->trustHosts();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Indonesian error pages for browser requests. Server errors keep Laravel's
        // debug page while APP_DEBUG is on; production never shows error details.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();
            $handled = [403, 404, 419, 429, 500, 503];

            if (! in_array($status, $handled, true)
                || $request->expectsJson()
                || $request->hasHeader('X-Livewire')
                || ($status >= 500 && config('app.debug'))) {
                return $response;
            }

            if ($status === 419) {
                return back()->withErrors(['form' => 'Sesi Anda telah berakhir. Silakan muat ulang halaman dan coba lagi.']);
            }

            return Inertia::render('error', ['status' => $status])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })->create();
