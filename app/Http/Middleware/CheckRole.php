<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        if (!Auth::check()) {
            return redirect('login');
        }

        $user = Auth::user();

        // trim untuk jaga-jaga
        $roles = array_map('trim', $roles);

        if (in_array($user->role, $roles)) {
            return $next($request);
        }

        abort(403, 'Anda tidak punya hak akses.');
    }
}
