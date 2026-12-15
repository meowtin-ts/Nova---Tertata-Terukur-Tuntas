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
            return (int) $task->project?->created_by === (int) $actor->id
                || (int) $task->user_id === (int) $actor->id
                || User::where('id', $task->user_id)->where('manager_id', $actor->id)->exists();
        }

        return (int) $task->user_id === (int) $actor->id;
    }
}
