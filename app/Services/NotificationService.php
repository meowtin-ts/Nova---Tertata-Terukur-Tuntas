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

        $creatorName = $creator?->name ?? 'User';

        foreach ($recipients as $user) {
            if ($user->id === $creatorId) continue;

            Notification::create([
                'user_id' => $user->id,
                'actor_id' => $creatorId,
                'type' => 'project.created',
                'title' => 'Project Baru Dibuat',
                'body' => "{$creatorName} membuat project: {$project->project_name}",
                'url' => route('project.show', $project->id),
                'notifiable_type' => 'App\Models\Project',
                'notifiable_id' => $project->id,
            ]);
        }
    }

    public static function notifyProjectUpdated($project, $updaterId)
    {
        $updater = User::find($updaterId);
        $updaterName = $updater?->name ?? 'User';
        $recipients = self::getRecipientsByRole(['admin', 'manager']);

        $staffIds = [];
        if (method_exists($project, 'project_task')) {
            $tasks = $project->project_task()->with('assignees:id')->get(['id', 'user_id']);
            foreach ($tasks as $t) {
                if ($t->user_id) {
                    $staffIds[] = (int) $t->user_id;
                }
                foreach ($t->assignees as $assignee) {
                    $staffIds[] = (int) $assignee->id;
                }
            }
            $staffIds = array_values(array_unique(array_filter($staffIds)));
        }
        if (!empty($staffIds)) {
            $staffUsers = User::whereIn('id', $staffIds)->get();
            $recipients = $recipients->merge($staffUsers)->unique('id');
        }

        foreach ($recipients as $user) {
            if ($user->id === $updaterId) continue;

            Notification::create([
                'user_id' => $user->id,
                'actor_id' => $updaterId,
                'type' => 'project.updated',
                'title' => 'Project Diperbarui',
                'body' => "{$updaterName} memperbarui project: {$project->project_name}",
                'url' => route('project.show', $project->id),
                'notifiable_type' => 'App\Models\Project',
                'notifiable_id' => $project->id,
            ]);
        }
    }

    public static function notifyTaskAssigned($task, $assignerId, ?array $targetUserIds = null)
    {
        $recipientIds = $targetUserIds !== null
            ? array_values(array_unique(array_filter(array_map('intval', $targetUserIds))))
            : ($task->user_id ? [(int) $task->user_id] : []);

        if ($recipientIds === []) {
            return;
        }

        $assigner = User::find($assignerId);
        $assignerName = $assigner?->name ?? 'User';
        $assignees = User::whereIn('id', $recipientIds)->get(['id']);

        foreach ($assignees as $assignee) {
            if ((int) $assignee->id === (int) $assignerId) {
                continue;
            }

            Notification::create([
                'user_id' => $assignee->id,
                'actor_id' => $assignerId,
                'type' => 'task.assigned',
                'title' => 'Tugas Baru Ditugaskan',
                'body' => "{$assignerName} menugaskan Anda: {$task->nama}",
                'url' => route('project.show', $task->project_id),
                'notifiable_type' => 'App\Models\ProjectTask',
                'notifiable_id' => $task->id,
            ]);
        }
    }

    public static function notifyTaskStatusChanged($task, $changerId)
    {
        $changer = User::find($changerId);
        $changerName = $changer?->name ?? 'User';

        // Notify manager, admin, and all assigned staff (if changed by someone else)
        $recipients = self::getRecipientsByRole(['admin', 'manager']);
        $assigneeIds = method_exists($task, 'assigneeIds')
            ? $task->assigneeIds()
            : ($task->user_id ? [(int) $task->user_id] : []);
        if (!empty($assigneeIds)) {
            $assignees = User::whereIn('id', $assigneeIds)->get();
            $recipients = $recipients->merge($assignees)->unique('id');
        }

        foreach ($recipients as $user) {
            if ($user->id === $changerId) continue;

            Notification::create([
                'user_id' => $user->id,
                'actor_id' => $changerId,
                'type' => 'task.status_changed',
                'title' => 'Status Tugas Berubah',
                'body' => "{$changerName} mengubah status tugas \"{$task->nama}\" menjadi {$task->status}",
                'url' => route('project.show', $task->project_id),
                'notifiable_type' => 'App\Models\ProjectTask',
                'notifiable_id' => $task->id,
            ]);
        }
    }

    public static function notifyMomCreated($mom, $creatorId, array $taggedUserIds = [])
    {
        $creator = User::find($creatorId);
        $creatorName = $creator?->name ?? 'User';
        $project = $mom->project;
        $projectName = $project?->project_name ?? '-';
        $taggedSet = array_flip(array_map('intval', $taggedUserIds));

        // Notify all roles (admin, manager, staff), with personalized tag message for tagged participants
        $recipients = self::getRecipientsByRole(['admin', 'manager', 'staff']);

        foreach ($recipients as $user) {
            if ((int) $user->id === (int) $creatorId) continue;

            $isTagged = isset($taggedSet[(int) $user->id]);

            Notification::create([
                'user_id' => $user->id,
                'actor_id' => $creatorId,
                'type' => $isTagged ? 'mom.tagged' : 'mom.created',
                'title' => $isTagged ? 'Anda Di-tag di Minutes of Meeting' : 'Minutes of Meeting Baru',
                'body' => $isTagged
                    ? "{$creatorName} men-tag Anda sebagai peserta pada MoM \"{$mom->topic}\" ({$projectName})"
                    : "{$creatorName} membuat MoM untuk project: {$projectName}",
                'url' => route('minutes-of-meeting.show', $mom->id),
                'notifiable_type' => 'App\Models\MinutesOfMeeting',
                'notifiable_id' => $mom->id,
            ]);
        }
    }

    public static function notifyMomParticipantsTagged($mom, int $actorId, array $taggedUserIds, bool $isUpdate = false): int
    {
        $actor = User::find($actorId);
        $actorName = $actor?->name ?? 'User';
        $projectName = $mom->project?->project_name ?? '-';
        $uniqueIds = array_values(array_unique(array_filter(array_map('intval', $taggedUserIds))));

        if (empty($uniqueIds)) {
            return 0;
        }

        $recipients = User::whereIn('id', $uniqueIds)->get();
        $count = 0;

        foreach ($recipients as $user) {
            if ((int) $user->id === $actorId) continue;

            Notification::create([
                'user_id' => $user->id,
                'actor_id' => $actorId,
                'type' => 'mom.tagged',
                'title' => $isUpdate ? 'Anda Di-tag di Pembaruan MoM' : 'Anda Di-tag di Minutes of Meeting',
                'body' => "{$actorName} men-tag Anda sebagai peserta pada MoM \"{$mom->topic}\" ({$projectName})",
                'url' => route('minutes-of-meeting.show', $mom->id),
                'notifiable_type' => 'App\Models\MinutesOfMeeting',
                'notifiable_id' => $mom->id,
            ]);
            $count++;
        }

        return $count;
    }

    public static function notifyManagerReportSent(User $sender, array $adminIds, array $stats, ?string $note = null): int
    {
        $admins = User::where('role', 'admin')
            ->whereIn('id', array_values(array_unique(array_map('intval', $adminIds))))
            ->get();

        $summary = sprintf(
            '%s mengirim Manager Report (%d project, %d berjalan, %d selesai, %d MoM bulan ini)',
            $sender->name,
            (int) ($stats['total'] ?? 0),
            (int) ($stats['running'] ?? 0),
            (int) ($stats['completed'] ?? 0),
            (int) ($stats['total_mom'] ?? 0)
        );
        $body = $note && trim($note) !== ''
            ? $summary . ' — Catatan: ' . trim($note)
            : $summary;

        $count = 0;
        foreach ($admins as $admin) {
            if ((int) $admin->id === (int) $sender->id) continue;

            Notification::create([
                'user_id' => $admin->id,
                'actor_id' => $sender->id,
                'type' => 'report.submitted',
                'title' => 'Laporan Manager Baru',
                'body' => $body,
                'url' => route('manager-report'),
                'notifiable_type' => User::class,
                'notifiable_id' => $sender->id,
            ]);
            $count++;
        }

        return $count;
    }

    private static function getRecipientsByRole(array $roles)
    {
        return User::whereIn('role', $roles)->get();
    }
}
