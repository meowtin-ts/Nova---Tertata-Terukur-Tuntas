<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * API guard: same RBAC rule as the web "permission" middleware, always
 * answering JSON and never redirecting.
 */
class EnsureApiPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $permissions = array_map('trim', $permissions);

        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return $next($request);
            }
        }

        return response()->json([
            'status' => false,
            'message' => 'Anda tidak memiliki hak akses.',
        ], 403);
    }
}
