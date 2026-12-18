<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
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
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'status' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'status' => true,
            'message' => 'Logout berhasil.',
        ]);
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->authService->register($request->validated());
        $deviceName = (string) ($request->input('device_name') ?: 'mobile');
        $token = $this->authService->createToken($user, $deviceName);

        return response()->json([
            'status' => true,
            'message' => 'Registrasi berhasil.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
            ],
        ], 201);
    }

    public function google(Request $request): JsonResponse
    {
        $request->validate([
            'access_token' => ['required', 'string'],
        ]);

        try {
            $user = $this->authService->loginWithGoogleToken((string) $request->input('access_token'));
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Token Google tidak valid atau gagal diverifikasi.',
            ], 401);
        }

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Akun Google tidak memiliki email yang terverifikasi.',
            ], 422);
        }

        $deviceName = (string) ($request->input('device_name') ?: 'mobile');
        $token = $this->authService->createToken($user, $deviceName);

        return response()->json([
            'status' => true,
            'message' => 'Login Google berhasil.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
            ],
        ]);
    }
}
