<?php

use App\Http\Middleware\RequestId;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SessionTimeout;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [
            RequestId::class,
        ]);
        $middleware->web(append: [
            SessionTimeout::class,
            SecurityHeaders::class,
        ]);
        $middleware->alias([
            'tenant' => ResolveTenant::class,
        ]);
        // CSRF-exempt only the signature-verified public webhooks.
        $middleware->validateCsrfTokens(except: [
            'api/webhooks/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            $requestId = $request->attributes->get('request_id');
            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
            $map = [400 => 'bad_request', 401 => 'unauthenticated', 403 => 'forbidden', 404 => 'not_found', 409 => 'conflict', 422 => 'validation_failed', 429 => 'rate_limited', 503 => 'unavailable'];
            if ($e instanceof ValidationException) {
                return response()->json([
                    'error' => ['code' => 'validation_failed', 'message' => 'The given data was invalid.', 'fieldErrors' => $e->errors()],
                    'requestId' => $requestId,
                ], 422);
            }

            return response()->json([
                'error' => ['code' => $map[$status] ?? 'server_error', 'message' => $status === 500 ? 'Server error' : ($e->getMessage() ?: 'Error')],
                'requestId' => $requestId,
            ], $status);
        });
    })->create();
