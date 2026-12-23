<?php

namespace App\Policies;

use App\Models\ProjectTask;
use App\Models\User;

/**
 * Authorization rules for ProjectTask status toggling.
 */
class ProjectTaskPolicy
{
    public function toggleTarget(User $actor, ProjectTask $task): bool
    {
        if (! $actor->hasPermission('manage_tasks')) {
            return false;
        }

        if ($actor->role === 'manager') {
            $teamIds = $actor->teamMemberIdsWithSelf();

            return (int) $task->project?->created_by === (int) $actor->id
                || $teamIds->contains((int) $task->user_id)
                || $task->assignees()->whereIn('users.id', $teamIds)->exists();
        }

        return (int) $task->user_id === (int) $actor->id
            || $task->assignees()->where('users.id', $actor->id)->exists();
    }

    /**
     * Update status/progress: requires manage_tasks and access to the task.
     */
    public function update(User $actor, ProjectTask $task): bool
    {
        if (! $actor->hasPermission('manage_tasks')) {
            return false;
        }

        if ($actor->role === 'manager') {
            if ($actor->hasPermission('manage_projects')) {
                return true;
            }

            $teamIds = $actor->teamMemberIdsWithSelf();

            return (int) $task->project?->created_by === (int) $actor->id
                || $teamIds->contains((int) $task->user_id)
                || $task->assignees()->whereIn('users.id', $teamIds)->exists();
        }

        if ($actor->role === 'staff') {
            return (int) $task->user_id === (int) $actor->id
                || $task->assignees()->where('users.id', $actor->id)->exists();
        }

        return false;
    }
}
