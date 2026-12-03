<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    public static function notifyProjectCreated($project, $creatorId)
    {
        $creator = User::find($creatorId);
        $recipients = self::getRecipientsByRole(['admin', 'manager']);

        foreach ($recipients as $user) {
            if ($user->id === $creatorId) continue;

            Notification::create([
                'user_id' => $user->id,
                'actor_id' => $creatorId,
                'type' => 'project.created',
                'title' => 'Project Baru Dibuat',
                'body' => "{$creator->name} membuat project: {$project->project_name}",
                'url' => route('project.show', $project->id),
                'notifiable_type' => 'App\Models\Project',
                'notifiable_id' => $project->id,
            ]);
        }
    }

    public static function notifyProjectUpdated($project, $updaterId)
    {
        $updater = User::find($updaterId);
        $recipients = self::getRecipientsByRole(['admin', 'manager']);

        foreach ($recipients as $user) {
            if ($user->id === $updaterId) continue;

            Notification::create([
                'user_id' => $user->id,
                'actor_id' => $updaterId,
                'type' => 'project.updated',
                'title' => 'Project Diperbarui',
                'body' => "{$updater->name} memperbarui project: {$project->project_name}",
                'url' => route('project.show', $project->id),
                'notifiable_type' => 'App\Models\Project',
                'notifiable_id' => $project->id,
            ]);
        }
    }

    public static function notifyTaskAssigned($task, $assignerId)
    {
        if (!$task->user_id) return;

        $assigner = User::find($assignerId);
        $assignee = User::find($task->user_id);

        if (!$assignee || $assignee->id === $assignerId) return;

        Notification::create([
            'user_id' => $assignee->id,
            'actor_id' => $assignerId,
            'type' => 'task.assigned',
            'title' => 'Tugas Baru Ditugaskan',
            'body' => "{$assigner->name} menugaskan Anda: {$task->nama}",
            'url' => route('project.show', $task->project_id),
            'notifiable_type' => 'App\Models\ProjectTask',
            'notifiable_id' => $task->id,
        ]);
    }

    public static function notifyTaskStatusChanged($task, $changerId)
    {
        $changer = User::find($changerId);
        $project = $task->project;

        // Notify manager and admin
        $recipients = self::getRecipientsByRole(['admin', 'manager']);

        foreach ($recipients as $user) {
            if ($user->id === $changerId) continue;

            Notification::create([
                'user_id' => $user->id,
                'actor_id' => $changerId,
                'type' => 'task.status_changed',
                'title' => 'Status Tugas Berubah',
                'body' => "{$changer->name} mengubah status tugas \"{$task->nama}\" menjadi {$task->status}",
                'url' => route('project.show', $task->project_id),
                'notifiable_type' => 'App\Models\ProjectTask',
                'notifiable_id' => $task->id,
            ]);
        }
    }

    public static function notifyMomCreated($mom, $creatorId)
    {
        $creator = User::find($creatorId);
        $project = $mom->project;

        // Notify all project stakeholders
        $recipients = self::getRecipientsByRole(['admin', 'manager', 'staff']);

        foreach ($recipients as $user) {
            if ($user->id === $creatorId) continue;

            Notification::create([
                'user_id' => $user->id,
                'actor_id' => $creatorId,
                'type' => 'mom.created',
                'title' => 'Minutes of Meeting Baru',
                'body' => "{$creator->name} membuat MoM untuk project: {$project->project_name}",
                'url' => route('minutes-of-meeting.show', $mom->id),
                'notifiable_type' => 'App\Models\MinutesOfMeeting',
                'notifiable_id' => $mom->id,
            ]);
        }
    }

    private static function getRecipientsByRole(array $roles)
    {
        return User::whereIn('role', $roles)->get();
    }
}
