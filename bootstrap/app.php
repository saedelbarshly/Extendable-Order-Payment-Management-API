<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Register JWT authentication middleware
        $middleware->alias([
            'jwt.auth' => \App\Http\Middleware\JWTAuthMiddleware::class,
        ]);

        // Force JSON responses for API routes
        $middleware->api(prepend: [
            \Illuminate\Http\Middleware\ValidatePostSize::class,
            \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            // Force JSON for all API routes
            if ($request->is('api/*')) {
                
                // Validation errors
                if ($e instanceof \Illuminate\Validation\ValidationException) {
                    return response()->json([
                        'message' => 'Validation failed.',
                        'errors' => $e->errors(),
                    ], 422);
                }

                # Handle Throttle exceptions
                if ($e instanceof \Illuminate\Http\Exceptions\ThrottleRequestsException) {
                    return response()->json([
                        'status' => 'fail',
                        'message' => 'Too many requests, please try again after a while'
                    ], 429);
                }

                # Handle HTTP exceptions
                if ($e instanceof HttpException) {
                    return response()->json([
                        'status' => 'fail',
                        'message' => match ($e->getStatusCode()) {
                            Response::HTTP_FORBIDDEN => 'You are not authorized to perform this action',
                            Response::HTTP_NOT_FOUND => $e->getMessage() ?: 'Resource not found',
                            default => $e->getMessage() ?: 'An error occurred'
                        }
                    ], $e->getStatusCode());
                }

                # Model not found
                if ($e instanceof ModelNotFoundException) {
                    return response()->json([
                        'status' => 'fail',
                        'message' => 'Data not found'
                    ], 404);
                }

                # Unauthenticated
                if ($e instanceof AuthenticationException) {
                    return response()->json([
                        'status' => 'fail',
                        'message' => 'Unauthenticated, you have to login first'
                    ], 401);
                }

                # Catch all for API routes - return JSON
                if (config('app.debug')) {
                    return response()->json([
                        'message' => $e->getMessage(),
                        'exception' => get_class($e),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ], 500);
                }

                return response()->json([
                    'message' => 'An error occurred.',
                ], 500);
            }

            # fallback: return null to let Laravel handle
            return null;
        });
    })->create();
