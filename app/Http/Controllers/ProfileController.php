<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\ProfileService;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function index(ProfileService $profileService, ?int $id = null)
    {
        return view('pages.profile.index', $profileService->buildProfileData(Auth::user(), $id));
    }

    public function edit()
    {
        $user = Auth::user();

        return view('pages.profile.edit', [
            'user' => $user,
            'breadcrumb' => ['main' => 'Profil', 'sub' => 'Edit Profil'],
            'bannerUrl' => $user->bannerUrl(),
            'photoUrl' => $user->photoUrl(),
            'defaultPhotoUrl' => asset('media/avatars/blank.png'),
            'defaultBannerUrl' => asset('media/misc/auth-bg.png'),
        ]);
    }

    public function update(UpdateProfileRequest $request, ProfileService $profileService)
    {
        $result = $profileService->updateProfile(Auth::user(), $request->validated(), $request);

        if (!$result['ok']) {
            return back()->withErrors($result['errors'])->withInput();
        }

        return redirect()->route('profile.index')
            ->with('success', 'Profil berhasil diperbarui!');
    }

    public function deletePhoto()
    {
        $user = Auth::user();

        if ($user->photo) {
            $user->update([
                'photo' => null,
                'photo_pos_x' => 50,
                'photo_pos_y' => 50,
                'photo_zoom' => 1,
            ]);

            if (request()->expectsJson()) {
                return response()->json(['status' => true, 'message' => 'Foto profil berhasil direset ke default.']);
            }

            return back()->with('success', 'Foto profil berhasil direset ke default.');
        }

        if (request()->expectsJson()) {
            return response()->json(['status' => false, 'message' => 'Foto profil sudah default.']);
        }

        return back()->with('error', 'Foto profil tidak ditemukan.');
    }

    public function deleteBanner()
    {
        $user = Auth::user();

        if ($user->banner) {
            $user->update([
                'banner' => null,
                'banner_pos_x' => 50,
                'banner_pos_y' => 50,
                'banner_zoom' => 1,
            ]);

            if (request()->expectsJson()) {
                return response()->json(['status' => true, 'message' => 'Banner profil berhasil direset ke default.']);
            }

            return back()->with('success', 'Banner profil berhasil direset ke default.');
        }

        if (request()->expectsJson()) {
            return response()->json(['status' => false, 'message' => 'Banner profil sudah default.']);
        }

        return back()->with('error', 'Banner profil tidak ditemukan.');
    }
}
