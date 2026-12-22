<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\AuthService;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly PermissionService $permissionService
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $user = $this->authService->attemptLogin(
            (string) $credentials['email'],
            (string) $credentials['password']
        );

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Email atau password yang Anda masukkan salah.',
            ], 401);
        }

        $deviceName = (string) ($request->input('device_name') ?: 'mobile');
        $token = $this->authService->createToken($user, $deviceName);

        return response()->json([
            'status' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => $this->userPayload($user),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'status' => true,
            'data' => $this->userPayload($user),
        ]);
    }

    /**
     * User data needed by the Flutter client, including current role permissions.
     */
    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'role_label' => $user->role_label,
            'category' => $user->category,
            'category_label' => $user->category_label,
            'permissions' => $this->permissionService->permissionsForRole($user->role),
        ];
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'status' => true,
            'message' => 'Logout berhasil.',
        ]);
    }
}
