<?php

use App\Http\Middleware\ApplySiteSettings;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\TrackVisitor;
use App\Http\Middleware\UseVisitorIpFromCloudflare;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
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
        // Only the visitor's address is taken from the proxies, never the host name.
        $middleware->prepend(UseVisitorIpFromCloudflare::class);
        $middleware->trustProxies(at: UseVisitorIpFromCloudflare::trustedProxies(), headers: Request::HEADER_X_FORWARDED_FOR);

        $middleware->web(append: [
            ApplySiteSettings::class,
            HandleInertiaRequests::class,
            TrackVisitor::class,
        ]);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        // Signed-in users who open /login or /register go back to their own panel.
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->homeRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Inertia shows an HTML error in a modal over the current page. In production, send
        // page visits that fail to a full page load instead, which shows the branded error page
        // from resources/views/errors. In debug mode the modal keeps showing the details.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $isPageVisit = $request->header('X-Inertia') && $request->isMethod('GET');

            if ($isPageVisit && ! config('app.debug') && in_array($response->getStatusCode(), [403, 404, 429, 500, 503], true)) {
                return Inertia::location($request->fullUrl());
            }

            return $response;
        });
    })->create();
