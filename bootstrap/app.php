<?php

use App\Http\Middleware\CheckRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )   
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => CheckRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Handle session expired (419 CSRF token mismatch)
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi berakhir. Silakan muat ulang halaman.',
                    'session_expired' => true
                ], 419);
            }
            
            // Save intended URL for redirect after login
            if (!$request->is('login') && !$request->is('refresh-csrf')) {
                session()->put('url.intended', $request->fullUrl());
            }
            
            return redirect()->route('login')
                ->with('warning', 'Sesi Anda telah berakhir. Silakan masuk lagi.');
        });
        
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $message = 'Ukuran total file unggahan melebihi batas server. Pastikan banner maksimal 8 MB dan foto maksimal 5 MB.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 413);
            }
            $target = $request->is('profile*') ? route('profile.edit') : url()->previous();
            return redirect()->to($target)
                ->withErrors(['banner' => $message])
                ->with('error', $message);
        });
    })->create();
