<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use App\Support\MediaStorage;
use App\Support\PasswordSafety;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

/**
 * Handles profile view aggregation and media/password updates.
 */
class ProfileService
{
    public function buildProfileData(User $viewer, ?int $id = null): array
    {
        $user = $viewer;
        $isOwnProfile = true;

        if ($id !== null && (int) $id !== (int) $viewer->id) {
            $target = User::with(['manager', 'createdProjects', 'assignedTasks.project'])->findOrFail($id);

            if (Gate::denies('viewProfile', $target)) {
                abort(403, 'Anda tidak memiliki akses ke profil user lain.');
            }

            $user = $target;
            $isOwnProfile = false;
        }

        $breadcrumb = $isOwnProfile
            ? ['main' => 'Profil', 'sub' => 'Index']
            : ['main' => 'User Management', 'sub' => 'Profil User'];

        $projectQuery = Project::query();
        if ($isOwnProfile) {
            if ($user->role === 'manager') {
                $projectQuery->where('created_by', $user->id);
            } elseif ($user->role !== 'admin') {
                $projectQuery->where(function ($q) use ($user) {
                    $q->whereHas('project_task', function ($tq) use ($user) {
                        $tq->where('user_id', $user->id)
                            ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $user->id));
                    });
                    if ($user->manager_id) {
                        $q->orWhere('created_by', $user->manager_id);
                    }
                });
            }
        } else {
            $projectQuery->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhereHas('project_task', function ($tq) use ($user) {
                        $tq->where('user_id', $user->id)
                            ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $user->id));
                    });
            });
        }

        $projectCount = (clone $projectQuery)->count();
        $completedCount = (clone $projectQuery)->where('status', 'completed')->count();
        $runningCount = (clone $projectQuery)->where('status', 'running')->count();
        $recentProjects = (clone $projectQuery)->latest()->take(3)->get();
        $tracks = $user->audioTracks()->orderBy('sort_order')->get();

        $bannerUrl = $user->banner ? url('/user-banner/' . basename($user->banner)) : null;
        $photoUrl = $user->photoUrl();
        $completionRate = $projectCount > 0 ? round(($completedCount / $projectCount) * 100) : 0;
        $memberSince = $user->created_at ? $user->created_at->format('M Y') : '-';
        $hasRecentProjects = $recentProjects->isNotEmpty();
        $profileConfigJson = json_encode(['preferencesUrl' => route('settings.preferences.update')]);

        return compact(
            'user',
            'viewer',
            'isOwnProfile',
            'projectCount',
            'completedCount',
            'runningCount',
            'recentProjects',
            'tracks',
            'breadcrumb',
            'bannerUrl',
            'photoUrl',
            'completionRate',
            'memberSince',
            'hasRecentProjects',
            'profileConfigJson'
        );
    }

    public function updateProfile(User $user, array $validated, Request $request): array
    {
        $dataToUpdate = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'pic_user' => $validated['pic_user'] ?? null,
            'photo_pos_x' => round((float) ($validated['photo_pos_x'] ?? $user->photo_pos_x ?? 50), 2),
            'photo_pos_y' => round((float) ($validated['photo_pos_y'] ?? $user->photo_pos_y ?? 50), 2),
            'photo_zoom' => round((float) ($validated['photo_zoom'] ?? $user->photo_zoom ?? 1), 2),
            'banner_pos_x' => round((float) ($validated['banner_pos_x'] ?? $user->banner_pos_x ?? 50), 2),
            'banner_pos_y' => round((float) ($validated['banner_pos_y'] ?? $user->banner_pos_y ?? 50), 2),
            'banner_zoom' => round((float) ($validated['banner_zoom'] ?? $user->banner_zoom ?? 1), 2),
        ];

        if (!empty($validated['password'])) {
            if (!PasswordSafety::verifyAndUpgrade($user, (string) $request->current_password)) {
                return ['ok' => false, 'errors' => ['current_password' => 'Password saat ini tidak sesuai.']];
            }
            $dataToUpdate['password'] = Hash::make($validated['password']);
        }

        if ($request->boolean('remove_photo')) {
            $dataToUpdate['photo'] = null;
            $dataToUpdate['photo_pos_x'] = 50;
            $dataToUpdate['photo_pos_y'] = 50;
            $dataToUpdate['photo_zoom'] = 1;
        }

        $uploadedPhotoFilename = null;
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'png');
            $filename = time() . '_photo_' . $user->id . '.' . $ext;
            if (!MediaStorage::storeUploaded($file, 'users', $filename)) {
                return ['ok' => false, 'errors' => ['photo' => MediaStorage::uploadFailureMessage('Gagal menyimpan file foto ke storage')]];
            }
            $uploadedPhotoFilename = $filename;
            $dataToUpdate['photo'] = $filename;
        }

        if ($request->boolean('remove_banner')) {
            $dataToUpdate['banner'] = null;
            $dataToUpdate['banner_pos_x'] = 50;
            $dataToUpdate['banner_pos_y'] = 50;
            $dataToUpdate['banner_zoom'] = 1;
        }

        if ($request->hasFile('banner')) {
            $file = $request->file('banner');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'gif');
            $filename = time() . '_banner_' . $user->id . '.' . $ext;
            if (!MediaStorage::storeUploaded($file, 'banners', $filename)) {
                if ($uploadedPhotoFilename !== null) {
                    MediaStorage::deleteStored($uploadedPhotoFilename, 'users');
                }

                return ['ok' => false, 'errors' => ['banner' => MediaStorage::uploadFailureMessage('Gagal menyimpan file banner ke storage')]];
            }
            $dataToUpdate['banner'] = $filename;
        }

        $user->update($dataToUpdate);

        return ['ok' => true];
    }
}
