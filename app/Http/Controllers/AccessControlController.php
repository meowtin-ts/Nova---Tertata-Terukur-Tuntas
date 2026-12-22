<?php

namespace App\Http\Controllers;

use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Discord-style access control page: manage the permission set of each role.
 */
class AccessControlController extends Controller
{
    public function index(PermissionService $permissionService)
    {
        Gate::authorize('manage-permissions');

        return view('pages.access-control.index', [
            'breadcrumb' => ['main' => 'Hak Akses', 'sub' => 'Role & Permission'],
            'catalog' => PermissionService::catalog(),
            'roles' => PermissionService::ROLES,
            'roleLabels' => ['manager' => 'Manager', 'staff' => 'Staff'],
            'matrix' => $permissionService->matrix(),
        ]);
    }

    public function update(Request $request, PermissionService $permissionService)
    {
        Gate::authorize('manage-permissions');

        $rolePermissions = (array) $request->input('permissions', []);

        $selections = [];
        foreach (PermissionService::ROLES as $role) {
            $selections[$role] = array_values((array) ($rolePermissions[$role] ?? []));
        }

        $permissionService->sync($selections);

        return redirect()
            ->route('access-control.index')
            ->with('success', 'Hak akses role berhasil diperbarui.');
    }
}
