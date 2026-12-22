<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Web guard: allow the request only when the user's role owns one of the
 * required RBAC permissions.
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, ...$permissions)
    {
        if (! Auth::check()) {
            return redirect('login');
        }

        $user = Auth::user();
        $permissions = array_map('trim', $permissions);

        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return $next($request);
            }
        }

        abort(403, 'Anda tidak punya hak akses.');
    }
}
