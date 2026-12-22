<?php

namespace App\Policies;

use App\Models\ActivityLog;
use App\Models\User;

class ActivityLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('view_activity_logs');
    }

    public function view(User $user, ActivityLog $activityLog): bool
    {
        if (! $user->hasPermission('view_activity_logs')) {
            return false;
        }

        return ActivityLog::query()
            ->whereKey($activityLog->id)
            ->visibleTo($user)
            ->exists();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ActivityLog $activityLog): bool
    {
        return false;
    }

    public function delete(User $user, ActivityLog $activityLog): bool
    {
        return false;
    }
}
