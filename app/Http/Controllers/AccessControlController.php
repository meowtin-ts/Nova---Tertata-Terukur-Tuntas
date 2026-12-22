<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Access control page: pick a user first, then tick the features that user may use.
 */
class AccessControlController extends Controller
{
    public function index(Request $request, PermissionService $permissionService)
    {
        Gate::authorize('manage-permissions');

        $users = User::query()
            ->orderByRaw("CASE WHEN role = 'manager' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'category']);

        $selected = null;

        if ($request->filled('user')) {
            $selected = $users->firstWhere('id', (int) $request->input('user'));
        }

        $selected ??= $users->first();

        return view('pages.access-control.index', [
            'breadcrumb' => ['main' => 'Hak Akses', 'sub' => 'Izin per User'],
            'catalog' => PermissionService::catalog(),
            'users' => $users,
            'selected' => $selected,
            'selectedPermissions' => $selected
                ? $permissionService->permissionsForUser($selected)
                : [],
        ]);
    }

    public function update(Request $request, PermissionService $permissionService)
    {
        Gate::authorize('manage-permissions');

        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', Rule::in(PermissionService::keys())],
        ]);

        $userId = (int) $validated['user_id'];

        $permissionService->syncUser($userId, (array) ($validated['permissions'] ?? []));

        $name = User::find($userId)?->name ?? 'User';

        return redirect()
            ->route('access-control.index', ['user' => $userId])
            ->with('success', "Hak akses {$name} berhasil diperbarui.");
    }
}
