<?php

use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsureApiPermission;
use App\Http\Middleware\EnsureApiRole;
use App\Http\Middleware\EnsurePermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => CheckRole::class,
            'api.role' => EnsureApiRole::class,
            'permission' => EnsurePermission::class,
            'api.permission' => EnsureApiPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $renderApiException = function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = match (true) {
                $e instanceof ValidationException => 422,
                $e instanceof \Illuminate\Auth\AuthenticationException => 401,
                $e instanceof \Illuminate\Session\TokenMismatchException => 419,
                $e instanceof PostTooLargeException => 413,
                $e instanceof HttpExceptionInterface => $e->getStatusCode(),
                default => 500,
            };

            $message = match ($status) {
                401 => 'Unauthenticated.',
                403 => 'Forbidden.',
                404 => 'Not found.',
                413 => 'Payload too large.',
                419 => 'CSRF token is not accepted for API requests.',
                422 => 'The given data was invalid.',
                default => $status >= 500 ? 'Server error.' : (trim($e->getMessage()) ?: 'Request failed.'),
            };

            $body = ['message' => $message];
            if ($e instanceof ValidationException) {
                $body['errors'] = $e->errors();
            }

            return response()->json($body, $status);
        };

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, \Throwable $e): bool => $request->is('api/*') || $request->expectsJson()
        );

        $handleTokenMismatch = function (Throwable $e, Request $request) use ($renderApiException) {
            if ($request->is('api/*')) {
                return $renderApiException($e, $request);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi berakhir. Silakan muat ulang halaman.',
                    'session_expired' => true,
                ], 419);
            }

            if (! $request->is('login') && ! $request->is('refresh-csrf') && $request->hasSession()) {
                $request->session()->put('url.intended', $request->fullUrl());
            }

            return redirect()->route('login')
                ->with('warning', 'Sesi Anda telah berakhir. Silakan masuk lagi.');
        };

        // Handle session expired (419 CSRF token mismatch - both raw and prepared HttpException)
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, Request $request) use ($handleTokenMismatch) {
            return $handleTokenMismatch($e, $request);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, Request $request) use ($handleTokenMismatch) {
            if ($e->getStatusCode() === 419) {
                return $handleTokenMismatch($e, $request);
            }

            return null;
        });

        // JSON 404 untuk permintaan AJAX/fetch (CRUD) supaya tidak memuat halaman error HTML.
        $handleNotFoundJson = function (Request $request) {
            if ($request->is('api/*')) {
                return null;
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Data tidak ditemukan atau sudah dihapus.',
                ], 404);
            }

            return null;
        };

        $exceptions->render(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e, Request $request) use ($handleNotFoundJson) {
            return $handleNotFoundJson($request);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, Request $request) use ($handleNotFoundJson) {
            return $handleNotFoundJson($request);
        });

        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $message = 'Ukuran total file unggahan melebihi batas server. Pastikan banner maksimal 8 MB dan foto maksimal 5 MB.';
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Payload too large.'], 413);
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 413);
            }
            $target = $request->is('profile*') ? route('profile.edit') : url()->previous();

            return redirect()->to($target)
                ->withErrors(['banner' => $message])
                ->with('error', $message);
        });

        $exceptions->render($renderApiException);
    })->create();
