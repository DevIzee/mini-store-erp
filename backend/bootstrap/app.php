<?php

use App\Modules\Core\Http\Middleware\CheckFiscalYear;
use App\Modules\Core\Http\Middleware\SetLocale;
use App\Modules\Core\Http\Middleware\SetTenantContext;
use App\Modules\Core\Http\Responses\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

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

            // Langue de la requête : users.language, puis Accept-Language, puis APP_LOCALE.
            $middleware->appendToGroup('api', SetLocale::class);

            // Les middleware « prioritaires » de Laravel (dont Authenticate) sont triés AVANT les autres :
            // sans cette ligne, SetLocale passerait après auth:sanctum et un 401 sortirait dans la
            // mauvaise langue. On le place juste avant l'authentification (après la session).
            $middleware->prependToPriorityList(AuthenticatesRequests::class, SetLocale::class);
        }
    )
    ->withExceptions(
        function (Exceptions $exceptions): void {
            $exceptions->shouldRenderJsonWhen(
                fn (Request $request) => $request->is('api/*'),
            );

            // 401 : enveloppe d'erreur unifiée sur l'API (code stable pour le front).
            $exceptions->render(function (AuthenticationException $e, Request $request) {
                if ($request->is('api/*')) {
                    return ApiResponse::error('UNAUTHENTICATED', 'errors.unauthenticated', 401);
                }
            });

            // 422 : enveloppe d'erreur + erreurs par champ (formulaires du front).
            $exceptions->render(function (ValidationException $e, Request $request) {
                if ($request->is('api/*')) {
                    return ApiResponse::error('VALIDATION_ERROR', 'errors.validation_error', 422, $e->errors());
                }
            });

            // 404 : route inexistante ET ressource introuvable (ModelNotFoundException est converti
            // en NotFoundHttpException par Laravel). Message générique : ne jamais révéler pourquoi
            // (isolation tenant, ADR-001).
            $exceptions->render(function (NotFoundHttpException $e, Request $request) {
                if ($request->is('api/*')) {
                    return ApiResponse::error('NOT_FOUND', 'errors.not_found', 404);
                }
            });

            // Statuts HTTP à enveloppe unifiée : 403 (policies, abort), 405, 419 (CSRF), 429 (throttle),
            // 503 (maintenance). Les en-têtes de l'exception sont conservés (Allow, Retry-After).
            // Autres statuts : rendu par défaut de Laravel.
            $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
                if (! $request->is('api/*')) {
                    return null;
                }

                $status = $e->getStatusCode();
                $errors = [
                    403 => ['FORBIDDEN', 'errors.forbidden'],
                    405 => ['METHOD_NOT_ALLOWED', 'errors.method_not_allowed'],
                    419 => ['CSRF_TOKEN_MISMATCH', 'errors.csrf_token_mismatch'],
                    429 => ['TOO_MANY_REQUESTS', 'errors.too_many_requests'],
                    503 => ['SERVICE_UNAVAILABLE', 'errors.service_unavailable'],
                ];

                if (! isset($errors[$status])) {
                    return null;
                }

                [$code, $messageKey] = $errors[$status];

                return ApiResponse::error($code, $messageKey, $status, null, $e->getHeaders());
            });

            // 500 : filet pour toute exception non gérée. Aucun détail technique renvoyé au client ;
            // le reporting (logs) est inchangé. Laissé au rendu par défaut en debug, pour les
            // HttpException non gérées ci-dessus et pour HttpResponseException.
            $exceptions->render(function (Throwable $e, Request $request) {
                if (
                    ! $request->is('api/*')
                    || config('app.debug')
                    || $e instanceof HttpExceptionInterface
                    || $e instanceof HttpResponseException
                ) {
                    return null;
                }

                return ApiResponse::error('INTERNAL_ERROR', 'errors.internal_error', 500);
            });
        }
    )->create();
