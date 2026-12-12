<?php

use App\Http\Middleware\EnsureGuestCookie;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\HandleSeoRedirects;
use App\Http\Middleware\RedirectToInstaller;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(HandleSeoRedirects::class);

        $middleware->web(append: [
            RedirectToInstaller::class,
            SetLocale::class,
            EnsureGuestCookie::class,
            HandleInertiaRequests::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'stripe/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if (! $request->expectsJson() && in_array($response->getStatusCode(), [404, 500], true)) {
                if ($response->getStatusCode() === 404) {
                    return Inertia::render('Errors/NotFound')
                        ->toResponse($request)
                        ->setStatusCode(404);
                }

                if (! app()->hasDebugModeEnabled()) {
                    return Inertia::render('Errors/ServerError')
                        ->toResponse($request)
                        ->setStatusCode(500);
                }
            }

            return $response;
        });
    })->create();
