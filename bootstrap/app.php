<?php

use App\Http\Middleware\AdminMiddleware;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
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
        $middleware->redirectGuestsTo(fn (Request $request): ?string => null);

        $middleware->alias([
            'admin' => AdminMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ValidationException $exception): JsonResponse {
            return ApiResponse::error('Data yang diberikan tidak valid.', 422, $exception->errors());
        });

        $exceptions->render(function (AuthenticationException $exception): JsonResponse {
            return ApiResponse::unauthorized();
        });

        $exceptions->render(function (AuthorizationException $exception): JsonResponse {
            return ApiResponse::forbidden();
        });

        $exceptions->render(function (Throwable $exception): JsonResponse {
            $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500;

            if ($status === 404) {
                return ApiResponse::notFound();
            }

            if ($status === 401) {
                return ApiResponse::unauthorized();
            }

            if ($status === 403) {
                return ApiResponse::forbidden();
            }

            if ($status === 405) {
                return ApiResponse::error('Metode HTTP tidak diizinkan.', 405);
            }

            if ($status === 429) {
                return ApiResponse::error('Terlalu banyak permintaan.', 429);
            }

            if ($status >= 500) {
                Log::error('Unhandled server exception.', [
                    'exception' => $exception,
                    'message' => $exception->getMessage(),
                    'trace' => $exception->getTraceAsString(),
                ]);

                return ApiResponse::serverError();
            }

            return ApiResponse::error('Terjadi kesalahan pada server.', $status);
        });
    })->create();
