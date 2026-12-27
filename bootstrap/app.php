<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Src\Pages\Domain\Exceptions\PageNotFoundException;
use Src\Shared\Infrastructure\Middleware\HandleInertiaRequests;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            require base_path('src/Auth/Infrastructure/Routes/auth.php');
            require base_path('src/QR/Infrastructure/Routes/qr.php');
            require base_path('src/Pages/Infrastructure/Routes/pages.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        // CSRF is enforced on every web route: Inertia and axios send X-XSRF-TOKEN automatically.

        // Render terminates TLS at its edge proxy and forwards plain HTTP
        // to this container. Without trusting that proxy, Laravel can't
        // see X-Forwarded-Proto and generates http:// asset/route URLs
        // on an https:// page (mixed-content errors).
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Missing page or someone else's page → 404 (never reveal it exists).
        $exceptions->map(
            PageNotFoundException::class,
            fn (PageNotFoundException $e) => new NotFoundHttpException($e->getMessage(), $e),
        );
    })->create();
