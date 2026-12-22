<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserManagement\Api\StoreUserApiRequest;
use App\Http\Requests\UserManagement\Api\UpdateUserApiRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userService
    ) {}

    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnless($request, 'view-users')) {
            return $denied;
        }

        $users = $this->userService->paginateUsers([
            'search' => $request->input('search', ''),
            'role' => $request->input('role'),
            'category' => $request->input('category'),
            'date_range' => $request->input('date_range'),
            'sort_by' => $request->input('sort_by', 'created_at'),
            'sort_dir' => $request->input('sort_dir', 'desc'),
            'per_page' => $request->input('per_page', 15),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Daftar user berhasil diambil.',
            'data' => $users,
        ]);
    }

    /**
     * GET /api/v1/users/options
     * Daftar user ringkas untuk pilihan (mis. peserta MoM), bisa diakses semua role.
     */
    public function options(): JsonResponse
    {
        $users = User::orderBy('name')
            ->get(['id', 'name', 'role', 'category'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
                'category' => $user->category,
            ])
            ->values();

        return response()->json([
            'status' => true,
            'message' => 'Daftar pilihan user berhasil diambil.',
            'data' => $users,
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $target = User::findOrFail($id);

        if (Gate::forUser($request->user())->denies('viewProfile', $target)) {
            return response()->json([
                'status' => false,
                'message' => 'Anda tidak memiliki akses untuk melihat profil user ini.',
            ], 403);
        }

        $user = $this->userService->findWithRelations($target->id);

        return response()->json([
            'status' => true,
            'message' => 'Detail user berhasil diambil.',
            'data' => $user,
        ]);
    }

    public function store(StoreUserApiRequest $request): JsonResponse
    {
        if ($denied = $this->denyUnless($request, 'create', User::class)) {
            return $denied;
        }

        $result = $this->userService->createUser($request->validated(), $request->file('photo'));

        if (! $result['ok']) {
            return response()->json([
                'status' => false,
                'message' => $result['error'],
            ], 422);
        }

        return response()->json([
            'status' => true,
            'message' => 'User '.$result['user']->name.' berhasil ditambahkan ke sistem.',
            'data' => $result['user'],
        ], 201);
    }

    public function update(UpdateUserApiRequest $request, int $id): JsonResponse
    {
        $target = User::findOrFail($id);

        if ($denied = $this->denyUnless($request, 'update', $target)) {
            return $denied;
        }

        $result = $this->userService->updateUser($target, $request->validated(), $request->file('photo'));

        if (! $result['ok']) {
            return response()->json([
                'status' => false,
                'message' => $result['error'],
            ], 422);
        }

        return response()->json([
            'status' => true,
            'message' => 'User '.$result['user']->name.' berhasil diperbarui.',
            'data' => $result['user'],
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $target = User::findOrFail($id);
        $response = Gate::forUser($request->user())->inspect('delete', $target);

        if ($response->denied()) {
            return response()->json([
                'status' => false,
                'message' => $response->message() ?: 'Anda tidak diizinkan menghapus user ini.',
            ], 403);
        }

        $userName = $target->name;

        // Tokens of a deleted account must not survive the deletion.
        $target->tokens()->delete();
        $this->userService->deleteUser($target);

        return response()->json([
            'status' => true,
            'message' => 'User '.$userName.' telah dihapus dari sistem.',
        ]);
    }

    /**
     * Check one ability and return the denial payload, or null when allowed.
     */
    private function denyUnless(Request $request, string $ability, mixed $arguments = null): ?JsonResponse
    {
        $response = Gate::forUser($request->user())->inspect($ability, $arguments);

        if ($response->allowed()) {
            return null;
        }

        return response()->json([
            'status' => false,
            'message' => $response->message() ?: 'Role Anda hanya memiliki akses baca pada User Management.',
        ], 403);
    }
}
