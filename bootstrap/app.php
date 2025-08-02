<?php

use App\Http\Middleware\SetTenantFromHeader;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn(Request $request) => null);
        $middleware->alias(['tenant.header' => SetTenantFromHeader::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Force JSON rendering for API requests
        $exceptions->shouldRenderJsonWhen(function (Request $request, \Throwable $e): bool {
            return str_starts_with($request->path(), 'api/') || $request->expectsJson();
        });

        // Handle unauthenticated exceptions
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'errors'  => 'Unauthenticated! Please login to access.',
            ], 401);
        });

        // 404 – Route or model not found
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (str_starts_with($request->path(), 'api/')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Not Found.',
                    'errors'  => 'Resource not found.',
                ], 404);
            }
        });

        // Handle access denied exceptions
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if (str_starts_with($request->path(), 'api/')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access Denied.',
                    'errors'  => 'You do not have permission to access this resource.',
                ], 403);
            }
        });

        // Optionally keep your existing ValidationException handler
        $exceptions->renderable(function (ValidationException $e, Request $request) {
            if ($e->status === 422) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors'  => $e->errors(),
                ], 422);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unexpected Error Occurs.',
                    'errors'  => $e->errors(),
                ], 417);
            }
        });

        // Catch-all handler for any other exceptions
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (str_starts_with($request->path(), 'api/')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Server Error.',
                    'errors'  => $e->getMessage(),
                ], 500);
            }
        });
    })->create();
