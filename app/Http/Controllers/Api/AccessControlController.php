<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * API version of the per-user access control page: pick a user, then tick the
 * features that user may use.
 */
class AccessControlController extends Controller
{
    public function index(Request $request, PermissionService $permissionService): JsonResponse
    {
        if ($denied = $this->denyUnlessCanManage($request)) {
            return $denied;
        }

        $users = $this->userOptions();

        $selectedId = (int) ($request->input('user_id') ?: ($users[0]['id'] ?? 0));
        $exists = collect($users)->contains(fn (array $user) => $user['id'] === $selectedId);

        if (! $exists) {
            $selectedId = (int) ($users[0]['id'] ?? 0);
        }

        return response()->json([
            'status' => true,
            'message' => 'Hak akses user berhasil diambil.',
            'data' => $this->payload($permissionService, $users, $selectedId),
        ]);
    }

    public function update(Request $request, PermissionService $permissionService): JsonResponse
    {
        if ($denied = $this->denyUnlessCanManage($request)) {
            return $denied;
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', Rule::in(PermissionService::keys())],
        ]);

        $userId = (int) $validated['user_id'];

        $permissionService->syncUser($userId, (array) ($validated['permissions'] ?? []));

        $users = $this->userOptions();

        return response()->json([
            'status' => true,
            'message' => 'Hak akses user berhasil diperbarui.',
            'data' => $this->payload($permissionService, $users, $userId),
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

    /**
     * @return array<int, array{id: int, name: string, role: string, role_label: string, category: ?string, category_label: string}>
     */
    private function userOptions(): array
    {
        return User::query()
            ->orderByRaw("CASE WHEN role = 'manager' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'category'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
                'role_label' => $user->role_label,
                'category' => $user->category,
                'category_label' => $user->category_label,
            ])
            ->values()
            ->all();
    }

    private function payload(PermissionService $permissionService, array $users, int $selectedId): array
    {
        return [
            'catalog' => PermissionService::catalog(),
            'users' => $users,
            'selected_user_id' => $selectedId,
            'permissions' => $selectedId
                ? $permissionService->permissionsForUser($selectedId)
                : [],
        ];
    }
}
