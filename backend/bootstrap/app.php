<?php

use App\Modules\Core\Http\Middleware\CheckFiscalYear;
use App\Modules\Core\Http\Middleware\SetTenantContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(
        function (Middleware $middleware): void {
            // Alias utilisés dans routes/api.php
            $middleware->alias(
                [
                    'set.tenant' => SetTenantContext::class,
                    'check.fiscal' => CheckFiscalYear::class,
                ]
            );

            // Session + CSRF pour la SPA
            // (Sanctum mode cookie, ADR-002) sur le groupe `api`.
            $middleware->statefulApi();
        }
    )
    ->withExceptions(
        function (Exceptions $exceptions): void {
            $exceptions->shouldRenderJsonWhen(
                fn (Request $request) => $request->is('api/*'),
            );
        }
    )->create();
