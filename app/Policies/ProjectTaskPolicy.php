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
        if ($actor->role === 'admin') {
            return true;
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
}
