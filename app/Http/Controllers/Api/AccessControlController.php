<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * API version of the Discord-style role access control page.
 */
class AccessControlController extends Controller
{
    public function index(Request $request, PermissionService $permissionService): JsonResponse
    {
        if ($denied = $this->denyUnlessCanManage($request)) {
            return $denied;
        }

        return response()->json([
            'status' => true,
            'message' => 'Hak akses role berhasil diambil.',
            'data' => $this->payload($permissionService),
        ]);
    }

    public function update(Request $request, PermissionService $permissionService): JsonResponse
    {
        if ($denied = $this->denyUnlessCanManage($request)) {
            return $denied;
        }

        $validated = $request->validate([
            'permissions' => ['required', 'array:manager,staff'],
            'permissions.manager' => ['sometimes', 'array'],
            'permissions.staff' => ['sometimes', 'array'],
            'permissions.*.*' => ['string', Rule::in(PermissionService::keys())],
        ]);

        $selections = [];
        foreach (PermissionService::ROLES as $role) {
            $selections[$role] = array_values((array) ($validated['permissions'][$role] ?? []));
        }

        $permissionService->sync($selections);

        return response()->json([
            'status' => true,
            'message' => 'Hak akses role berhasil diperbarui.',
            'data' => $this->payload($permissionService),
        ]);
    }

    private function denyUnlessCanManage(Request $request): ?JsonResponse
    {
        if (Gate::forUser($request->user())->allows('manage-permissions')) {
            return null;
        }

        return response()->json([
            'status' => false,
            'message' => 'Anda tidak memiliki hak akses.',
        ], 403);
    }

    private function payload(PermissionService $permissionService): array
    {
        return [
            'catalog' => PermissionService::catalog(),
            'roles' => PermissionService::ROLES,
            'role_labels' => ['manager' => 'Manager', 'staff' => 'Staff'],
            'matrix' => $permissionService->matrix(),
        ];
    }
}
