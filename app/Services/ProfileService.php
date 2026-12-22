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
        [$user, $isOwnProfile] = $this->resolveProfileUser($viewer, $id);

        $breadcrumb = $isOwnProfile
            ? ['main' => 'Profil', 'sub' => 'Index']
            : ['main' => 'User Management', 'sub' => 'Profil User'];

        $projectQuery = $this->projectQueryFor($user, $isOwnProfile);

        $projectCount = (clone $projectQuery)->count();
        $completedCount = (clone $projectQuery)->where('status', 'completed')->count();
        $runningCount = (clone $projectQuery)->where('status', 'running')->count();
        $recentProjects = (clone $projectQuery)->latest()->take(3)->get();
        $tracks = $user->audioTracks()->orderBy('sort_order')->get();

        $bannerUrl = $user->banner ? url('/user-banner/'.basename($user->banner)) : null;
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

    /**
     * Resolve the profile owner and enforce the same access rule as the web page.
     *
     * @return array{0: User, 1: bool}
     */
    public function resolveProfileUser(User $viewer, ?int $id = null): array
    {
        if ($id === null || (int) $id === (int) $viewer->id) {
            return [$viewer, true];
        }

        $target = User::with(['manager', 'createdProjects', 'assignedTasks.project'])->findOrFail($id);

        if (Gate::denies('viewProfile', $target)) {
            abort(403, 'Anda tidak memiliki akses ke profil user lain.');
        }

        return [$target, false];
    }

    /**
     * Same statistics as the web profile page, shaped for JSON responses.
     *
     * Presentation-only keys (breadcrumb, profileConfigJson) are intentionally
     * omitted so API consumers do not receive Blade view data.
     */
    public function buildProfileSummary(User $viewer, ?int $id = null): array
    {
        [$user, $isOwnProfile] = $this->resolveProfileUser($viewer, $id);

        $projectQuery = $this->projectQueryFor($user, $isOwnProfile);

        $projectCount = (clone $projectQuery)->count();
        $completedCount = (clone $projectQuery)->where('status', 'completed')->count();
        $runningCount = (clone $projectQuery)->where('status', 'running')->count();
        $recentProjects = (clone $projectQuery)->latest()->take(3)->get();

        return [
            'is_own_profile' => $isOwnProfile,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'role_label' => $user->role_label,
                'category' => $user->category,
                'category_label' => $user->category_label,
                'pic_user' => $user->pic_user,
                'photo_url' => $user->photoUrl(),
                'banner_url' => $user->banner ? url('/user-banner/'.basename($user->banner)) : null,
                'photo_style' => $user->photoStyle(),
                'banner_style' => $user->bannerStyle(),
                'member_since' => $user->created_at ? $user->created_at->format('M Y') : '-',
                'created_at' => $user->created_at,
            ],
            'stats' => [
                'project_count' => $projectCount,
                'completed_count' => $completedCount,
                'running_count' => $runningCount,
                'completion_rate' => $projectCount > 0 ? round(($completedCount / $projectCount) * 100) : 0,
            ],
            'recent_projects' => $recentProjects,
        ];
    }

    /**
     * Projects shown on a profile: owned, assigned, and (for own staff profile)
     * those created by their manager.
     */
    private function projectQueryFor(User $user, bool $isOwnProfile): \Illuminate\Database\Eloquent\Builder
    {
        $projectQuery = Project::query();

        if ($isOwnProfile) {
            if ($user->role === 'manager') {
                $projectQuery->where('created_by', $user->id);
            } else {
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

            return $projectQuery;
        }

        return $projectQuery->where(function ($q) use ($user) {
            $q->where('created_by', $user->id)
                ->orWhereHas('project_task', function ($tq) use ($user) {
                    $tq->where('user_id', $user->id)
                        ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $user->id));
                });
        });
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

        if (! empty($validated['password'])) {
            if (! PasswordSafety::verifyAndUpgrade($user, (string) $request->current_password)) {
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
            $filename = time().'_photo_'.$user->id.'.'.$ext;
            if (! MediaStorage::storeUploaded($file, 'users', $filename)) {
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
            $filename = time().'_banner_'.$user->id.'.'.$ext;
            if (! MediaStorage::storeUploaded($file, 'banners', $filename)) {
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

    /**
     * Reset the profile photo to the default avatar.
     *
     * @return bool true when a photo existed and was removed.
     */
    public function resetPhoto(User $user): bool
    {
        if (! $user->photo) {
            return false;
        }

        $user->update([
            'photo' => null,
            'photo_pos_x' => 50,
            'photo_pos_y' => 50,
            'photo_zoom' => 1,
        ]);

        return true;
    }

    /**
     * Reset the profile banner to the default.
     *
     * @return bool true when a banner existed and was removed.
     */
    public function resetBanner(User $user): bool
    {
        if (! $user->banner) {
            return false;
        }

        $user->update([
            'banner' => null,
            'banner_pos_x' => 50,
            'banner_pos_y' => 50,
            'banner_zoom' => 1,
        ]);

        return true;
    }
}
