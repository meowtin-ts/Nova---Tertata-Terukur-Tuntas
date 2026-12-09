<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Support\MediaStorage;
use App\Support\PasswordSafety;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * Display the authenticated user's profile — or, for admins/managers coming
     * from User Management, the profile of another user in read-only mode.
     */
    public function index(?int $id = null)
    {
        /** @var User $viewer */
        $viewer = Auth::user();
        $user = $viewer;
        $isOwnProfile = true;

        if ($id !== null && (int) $id !== (int) $viewer->id) {
            $target = User::with(['manager', 'createdProjects', 'assignedTasks.project'])->findOrFail($id);

            // Only admins and managers may look at someone else's profile.
            if (!in_array($viewer->role, ['admin', 'manager'], true)) {
                abort(403, 'Anda tidak memiliki akses ke profil user lain.');
            }

            $user = $target;
            $isOwnProfile = false;
        }

        $breadcrumb = $isOwnProfile
            ? ['main' => 'Profil', 'sub' => 'Index']
            : ['main' => 'User Management', 'sub' => 'Profil User'];

        // Personal projects of the displayed user (no implicit role-based widening
        // when an admin/manager inspects another account).
        $projectQuery = Project::query();

        if ($isOwnProfile) {
            if ($user->role === 'manager') {
                $projectQuery->where('created_by', $user->id);
            } elseif ($user->role !== 'admin') {
                $projectQuery->where(function ($q) use ($user) {
                    $q->whereHas('project_task', fn ($tq) => $tq->where('user_id', $user->id));
                    if ($user->manager_id) {
                        $q->orWhere('created_by', $user->manager_id);
                    }
                });
            }
        } else {
            $projectQuery->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhereHas('project_task', fn ($tq) => $tq->where('user_id', $user->id));
            });
        }

        $projectCount = (clone $projectQuery)->count();
        $completedCount = (clone $projectQuery)->where('status', 'completed')->count();
        $runningCount = (clone $projectQuery)->where('status', 'running')->count();
        $recentProjects = (clone $projectQuery)->latest()->take(3)->get();
        $tracks = $user->audioTracks()->orderBy('sort_order')->get();

        return view('pages.profile.index', compact(
            'user',
            'viewer',
            'isOwnProfile',
            'projectCount',
            'completedCount',
            'runningCount',
            'recentProjects',
            'tracks',
            'breadcrumb'
        ));
    }

    /**
     * Show the form for editing the authenticated user's profile
     */
    public function edit()
    {
        $breadcrumb = [
            'main' => 'Profil',
            'sub'  => 'Edit Profil',
        ];
        $user = Auth::user();

        return view('pages.profile.edit', compact('user', 'breadcrumb'));
    }

    /**
     * Update the authenticated user's profile
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $validated = $request->validate([
            'name'             => ['required', 'string', 'max:255'],
            'email'            => [
                'required',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
            'current_password' => ['nullable', 'required_with:password'],
            'password'         => ['nullable', 'string', 'min:8', 'confirmed'],
            'photo'            => ['nullable', 'file', 'mimes:' . MediaStorage::IMAGE_EXTENSIONS, 'max:5120'],
            'banner'           => ['nullable', 'file', 'mimes:' . MediaStorage::IMAGE_EXTENSIONS, 'max:8192'],
            'photo_pos_x'      => ['nullable', 'numeric', 'min:0', 'max:100'],
            'photo_pos_y'      => ['nullable', 'numeric', 'min:0', 'max:100'],
            'photo_zoom'       => ['nullable', 'numeric', 'min:1', 'max:3'],
            'banner_pos_x'     => ['nullable', 'numeric', 'min:0', 'max:100'],
            'banner_pos_y'     => ['nullable', 'numeric', 'min:0', 'max:100'],
            'banner_zoom'      => ['nullable', 'numeric', 'min:1', 'max:3'],
            'pic_user'         => ['nullable', 'string', 'max:255'],
        ], [
            'photo.uploaded'  => 'Foto gagal diunggah (kemungkinan melebihi batas upload server PHP/web server).',
            'photo.mimes'     => 'Format foto harus JPG, PNG, WEBP, atau GIF.',
            'photo.max'       => 'Ukuran foto maksimal 5 MB.',
            'banner.uploaded' => 'Banner gagal diunggah (periksa batas upload_max_filesize / post_max_size di server).',
            'banner.mimes'    => 'Format banner harus JPG, PNG, WEBP, atau GIF.',
            'banner.max'      => 'Ukuran banner maksimal 8 MB.',
        ]);

        $dataToUpdate = [
            'name'         => $validated['name'],
            'email'        => $validated['email'],
            'pic_user'     => $validated['pic_user'] ?? null,
            'photo_pos_x'  => round((float) ($validated['photo_pos_x'] ?? $user->photo_pos_x ?? 50), 2),
            'photo_pos_y'  => round((float) ($validated['photo_pos_y'] ?? $user->photo_pos_y ?? 50), 2),
            'photo_zoom'   => round((float) ($validated['photo_zoom'] ?? $user->photo_zoom ?? 1), 2),
            'banner_pos_x' => round((float) ($validated['banner_pos_x'] ?? $user->banner_pos_x ?? 50), 2),
            'banner_pos_y' => round((float) ($validated['banner_pos_y'] ?? $user->banner_pos_y ?? 50), 2),
            'banner_zoom'  => round((float) ($validated['banner_zoom'] ?? $user->banner_zoom ?? 1), 2),
        ];

        if (!empty($validated['password'])) {
            if (!PasswordSafety::verifyAndUpgrade($user, (string) $request->current_password)) {
                return back()->withErrors([
                    'current_password' => 'Password saat ini tidak sesuai.',
                ])->withInput();
            }

            $dataToUpdate['password'] = Hash::make($validated['password']);
        }

        if ($request->boolean('remove_photo')) {
            $this->deleteStoredMedia($user->photo, 'users');
            $dataToUpdate['photo'] = null;
            $dataToUpdate['photo_pos_x'] = 50;
            $dataToUpdate['photo_pos_y'] = 50;
            $dataToUpdate['photo_zoom'] = 1;
        }

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'png');
            $filename = time() . '_photo_' . $user->id . '.' . $ext;
            $stored = MediaStorage::storeUploaded($file, 'users', $filename);
            if (!$stored) {
                return back()->withErrors([
                    'photo' => MediaStorage::uploadFailureMessage('Gagal menyimpan file foto ke storage'),
                ])->withInput();
            }
            // Hapus foto lama setelah unggah baru berhasil, agar kegagalan tidak menghilangkan foto aktif.
            if ($user->photo !== $filename) {
                $this->deleteStoredMedia($user->photo, 'users');
            }
            $dataToUpdate['photo'] = $filename;
        }

        if ($request->boolean('remove_banner')) {
            $this->deleteStoredMedia($user->banner, 'banners');
            $dataToUpdate['banner'] = null;
            $dataToUpdate['banner_pos_x'] = 50;
            $dataToUpdate['banner_pos_y'] = 50;
            $dataToUpdate['banner_zoom'] = 1;
        }

        if ($request->hasFile('banner')) {
            $file = $request->file('banner');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'gif');
            $filename = time() . '_banner_' . $user->id . '.' . $ext;
            $stored = MediaStorage::storeUploaded($file, 'banners', $filename);
            if (!$stored) {
                return back()->withErrors([
                    'banner' => MediaStorage::uploadFailureMessage('Gagal menyimpan file banner ke storage'),
                ])->withInput();
            }
            // Hapus banner lama setelah unggah baru berhasil, agar kegagalan tidak menghilangkan banner aktif.
            if ($user->banner !== $filename) {
                $this->deleteStoredMedia($user->banner, 'banners');
            }
            $dataToUpdate['banner'] = $filename;
        }

        $user->update($dataToUpdate);

        return redirect()->route('profile.index')
            ->with('success', 'Profil berhasil diperbarui!');
    }

    /**
     * Delete user's profile photo
     */
    public function deletePhoto()
    {
        $user = Auth::user();

        if ($user->photo) {
            $this->deleteStoredMedia($user->photo, 'users');
            $user->update([
                'photo'       => null,
                'photo_pos_x' => 50,
                'photo_pos_y' => 50,
                'photo_zoom'  => 1,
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

    /**
     * Delete user's profile banner
     */
    public function deleteBanner()
    {
        $user = Auth::user();

        if ($user->banner) {
            $this->deleteStoredMedia($user->banner, 'banners');
            $user->update([
                'banner'       => null,
                'banner_pos_x' => 50,
                'banner_pos_y' => 50,
                'banner_zoom'  => 1,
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

    private function deleteStoredMedia(?string $storedValue, string $folder): void
    {
        MediaStorage::deleteStored($storedValue, $folder);
    }
}
