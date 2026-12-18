<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role guard untuk route API: sama aturannya dengan middleware "role" di web
 * (CheckRole), tetapi selalu menjawab JSON dan tidak pernah redirect.
 */
class EnsureApiRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $roles = array_map('trim', $roles);

        if (in_array($user->role, $roles, true)) {
            return $next($request);
        }

        return response()->json([
            'status' => false,
            'message' => 'Anda tidak memiliki hak akses.',
        ], 403);
    }
}
