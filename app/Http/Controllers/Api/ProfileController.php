<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService
    ) {}

    /**
     * Own profile: GET /api/v1/profile
     */
    public function show(Request $request): JsonResponse
    {
        $data = $this->profileService->buildProfileSummary($request->user());

        return response()->json([
            'status' => true,
            'message' => 'Profil berhasil diambil.',
            'data' => $data,
        ]);
    }

    /**
     * Another user's profile (read-only for roles with view_users): GET /api/v1/profile/{id}
     */
    public function showUser(Request $request, int $id): JsonResponse
    {
        $data = $this->profileService->buildProfileSummary($request->user(), $id);

        return response()->json([
            'status' => true,
            'message' => 'Profil user berhasil diambil.',
            'data' => $data,
        ]);
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $result = $this->profileService->updateProfile($user, $request->validated(), $request);

        if (! $result['ok']) {
            return response()->json([
                'status' => false,
                'message' => $this->firstError($result['errors'] ?? []),
                'errors' => $result['errors'] ?? [],
            ], 422);
        }

        return response()->json([
            'status' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => [
                'id' => $user->fresh()->id,
                'name' => $user->fresh()->name,
                'email' => $user->fresh()->email,
                'pic_user' => $user->fresh()->pic_user,
                'photo_url' => $user->fresh()->photoUrl(),
                'banner_url' => $user->fresh()->bannerUrl(),
                'photo_style' => $user->fresh()->photoStyle(),
                'banner_style' => $user->fresh()->bannerStyle(),
            ],
        ]);
    }

    public function deletePhoto(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $this->profileService->resetPhoto($user)) {
            return response()->json([
                'status' => false,
                'message' => 'Foto profil sudah default.',
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Foto profil berhasil direset ke default.',
        ]);
    }

    public function deleteBanner(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $this->profileService->resetBanner($user)) {
            return response()->json([
                'status' => false,
                'message' => 'Banner profil sudah default.',
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Banner profil berhasil direset ke default.',
        ]);
    }

    /**
     * @param  array<string, string|array<int, string>|null>  $errors
     */
    private function firstError(array $errors): string
    {
        foreach ($errors as $messages) {
            $first = is_array($messages) ? reset($messages) : $messages;
            if (is_string($first) && $first !== '') {
                return $first;
            }
        }

        return 'Profil gagal diperbarui.';
    }
}
