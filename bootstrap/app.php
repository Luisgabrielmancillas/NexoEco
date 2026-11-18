<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request; // <-- ¡Importante esta línea!

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: ['mercadopago/webhook', 'mercadopago/suscripciones/webhook']);
        $middleware->alias(['check.suscripcion' => \App\Http\Middleware\CheckSubscription::class, 'administrator' => \App\Http\Middleware\EnsureAdministrator::class, 'seller' => \App\Http\Middleware\EnsureSeller::class, 'moderator' => \App\Http\Middleware\EnsureModerator::class]);
        $middleware->web(
            replace: [\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class => \App\Http\Middleware\ValidateCsrfToken::class],
            append: [\App\Http\Middleware\PreventPageCache::class, \App\Http\Middleware\EnsureActiveAccount::class, \App\Http\Middleware\EnsureAccountArea::class, \App\Http\Middleware\RecordStaffActivity::class],
        );

        // Redirección para usuarios que ya tienen sesión activa
        $middleware->redirectUsersTo(function (Request $request) {
            if (! $request->user()->hasVerifiedEmail()) {
                return route('verification.notice');
            }

            return $request->user()->tieneTipo('administrador')
                ? route('administrador.dashboard')
                : route($request->user()->tieneTipo('moderador') ? 'moderador.dashboard' : 'comprador.dashboard');
        });

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private, max-age=0');
            if ($response instanceof \Illuminate\Http\JsonResponse) {
                $messages = [401 => 'Debe iniciar sesión para continuar.', 403 => 'No tiene permiso para realizar esta acción.', 404 => 'El recurso solicitado no está disponible.', 419 => 'Su sesión ha caducado. Actualice la página.', 429 => 'Demasiadas solicitudes. Espere e inténtelo de nuevo.', 500 => 'No se pudo completar la solicitud.', 503 => 'El servicio no está disponible temporalmente.'];
                $message = (string) ($response->getData(true)['message'] ?? '');
                $frameworkMessage = in_array($message, ['', 'Unauthenticated.', 'Unauthorized', 'Forbidden', 'This action is unauthorized.', 'Not Found', 'Server Error', 'Service Unavailable', 'Too Many Requests', 'CSRF token mismatch.'], true)
                    || str_starts_with($message, 'No query results for model')
                    || str_starts_with($message, 'The route ');
                if (isset($messages[$response->getStatusCode()]) && ($frameworkMessage || $response->getStatusCode() === 500)) {
                    $response->setData(['message' => $messages[$response->getStatusCode()]]);
                }
            }
            return $response;
        });
    })->create();
