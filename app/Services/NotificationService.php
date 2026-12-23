<?php

namespace App\Services;

use App\Models\MomLeave;
use App\Models\Notification;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Notifications are a side effect: a failure here must never break the
     * business action (project update, MoM creation, ...) that triggered it.
     *
     * The work runs in its own (nested) transaction so a PostgreSQL error only
     * rolls back to the savepoint instead of aborting the caller's transaction.
     */
    private static function guard(string $context, callable $callback): mixed
    {
        return self::attempt($context, $callback);
    }

    /**
     * Run notification work through the same failure-isolation and logging
     * rules, for callers that are not one of the notify* helpers.
     *
     * @internal
     */
    public static function attempt(string $context, callable $callback): mixed
    {
        try {
            return DB::transaction($callback);
        } catch (\Throwable $e) {
            Log::warning('Notification dispatch failed: '.$context, [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Insert all notification rows with a single query instead of one INSERT
     * per recipient (the previous per-row loop took seconds on real data).
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private static function insertMany(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        $now = now();

        foreach ($rows as $index => $row) {
            $rows[$index]['created_at'] = $now;
            $rows[$index]['updated_at'] = $now;
        }

        Notification::insert($rows);

        return count($rows);
    }

    public static function notifyProjectCreated($project, $creatorId)
    {
        return self::guard('project.created', function () use ($project, $creatorId) {
            $creator = User::find($creatorId);
            $creatorName = $creator?->name ?? 'User';
            $url = route('project.show', $project->id);

            $rows = [];
            foreach (self::getRecipientsByRole(['manager']) as $user) {
                if ((int) $user->id === (int) $creatorId) {
                    continue;
                }

                $rows[] = [
                    'user_id' => $user->id,
                    'actor_id' => $creatorId,
                    'type' => 'project.created',
                    'title' => 'Project Baru Dibuat',
                    'body' => "{$creatorName} membuat project: {$project->project_name}",
                    'url' => $url,
                    'notifiable_type' => 'App\Models\Project',
                    'notifiable_id' => $project->id,
                ];
            }

            return self::insertMany($rows);
        });
    }

    public static function notifyProjectUpdated($project, $updaterId)
    {
        return self::guard('project.updated', function () use ($project, $updaterId) {
            $recipientIds = self::projectUpdateRecipientIds($project);
            if ($recipientIds === []) {
                return 0;
            }

            // One query for both the recipients and the updater's display name.
            $users = User::whereIn('id', array_values(array_unique(array_merge($recipientIds, [(int) $updaterId]))))
                ->get(['id', 'name']);
            $updaterName = $users->firstWhere('id', (int) $updaterId)?->name ?? 'User';

            $url = route('project.show', $project->id);
            $rows = [];

            foreach ($users as $user) {
                if ((int) $user->id === (int) $updaterId) {
                    continue;
                }

                $rows[] = [
                    'user_id' => $user->id,
                    'actor_id' => $updaterId,
                    'type' => 'project.updated',
                    'title' => 'Project Diperbarui',
                    'body' => "{$updaterName} memperbarui project: {$project->project_name}",
                    'url' => $url,
                    'notifiable_type' => 'App\Models\Project',
                    'notifiable_id' => $project->id,
                ];
            }

            return self::insertMany($rows);
        });
    }

    /**
     * Manager ids plus everyone holding a task on the project, resolved
     * in two aggregate queries instead of one per relation.
     *
     * @return array<int, int>
     */
    private static function projectUpdateRecipientIds($project): array
    {
        // Manager + task owners + task assignees resolved in a single
        // round-trip: on a remote database every query costs a full network hop.
        $query = DB::table('users')
            ->whereIn('users.role', ['manager'])
            ->select('users.id as user_id');

        if (method_exists($project, 'project_task')) {
            $projectId = (int) $project->id;

            $query = $query->union(
                DB::table('project_tasks')
                    ->where('project_tasks.project_id', $projectId)
                    ->whereNotNull('project_tasks.user_id')
                    ->select('project_tasks.user_id')
            )->union(
                DB::table('project_task_user')
                    ->join('project_tasks', 'project_tasks.id', '=', 'project_task_user.project_task_id')
                    ->where('project_tasks.project_id', $projectId)
                    ->select('project_task_user.user_id')
            );
        }

        return array_values(array_unique(array_filter(array_map(
            'intval',
            $query->pluck('user_id')->all()
        ))));
    }

    public static function notifyTaskAssigned($task, $assignerId, ?array $targetUserIds = null)
    {
        return self::guard('task.assigned', function () use ($task, $assignerId, $targetUserIds) {
            $recipientIds = $targetUserIds !== null
                ? array_values(array_unique(array_filter(array_map('intval', $targetUserIds))))
                : ($task->user_id ? [(int) $task->user_id] : []);

            if ($recipientIds === []) {
                return 0;
            }

            $assigner = User::find($assignerId);
            $assignerName = $assigner?->name ?? 'User';
            $url = route('project.show', $task->project_id);

            $rows = [];
            foreach (User::whereIn('id', $recipientIds)->get(['id']) as $assignee) {
                if ((int) $assignee->id === (int) $assignerId) {
                    continue;
                }

                $rows[] = [
                    'user_id' => $assignee->id,
                    'actor_id' => $assignerId,
                    'type' => 'task.assigned',
                    'title' => 'Tugas Baru Ditugaskan',
                    'body' => "{$assignerName} menugaskan Anda: {$task->nama}",
                    'url' => $url,
                    'notifiable_type' => 'App\Models\ProjectTask',
                    'notifiable_id' => $task->id,
                ];
            }

            return self::insertMany($rows);
        });
    }

    public static function notifyTaskStatusChanged($task, $changerId)
    {
        return self::guard('task.status_changed', function () use ($task, $changerId) {
            $changer = User::find($changerId);
            $changerName = $changer?->name ?? 'User';

            // Notify managers and all assigned staff (if changed by someone else)
            $recipients = self::getRecipientsByRole(['manager']);
            $assigneeIds = method_exists($task, 'assigneeIds')
                ? $task->assigneeIds()
                : ($task->user_id ? [(int) $task->user_id] : []);

            if (! empty($assigneeIds)) {
                $assignees = User::whereIn('id', $assigneeIds)->get();
                $recipients = $recipients->merge($assignees)->unique('id');
            }

            $url = route('project.show', $task->project_id);
            $rows = [];

            foreach ($recipients as $user) {
                if ((int) $user->id === (int) $changerId) {
                    continue;
                }

                $rows[] = [
                    'user_id' => $user->id,
                    'actor_id' => $changerId,
                    'type' => 'task.status_changed',
                    'title' => 'Status Tugas Berubah',
                    'body' => "{$changerName} mengubah status tugas \"{$task->nama}\" menjadi {$task->status}",
                    'url' => $url,
                    'notifiable_type' => 'App\Models\ProjectTask',
                    'notifiable_id' => $task->id,
                ];
            }

            return self::insertMany($rows);
        });
    }

    public static function notifyMomCreated($mom, $creatorId, array $taggedUserIds = [])
    {
        return self::guard('mom.created', function () use ($mom, $creatorId, $taggedUserIds) {
            $creator = User::find($creatorId);
            $creatorName = $creator?->name ?? 'User';
            $projectName = $mom->project?->project_name ?? '-';
            $taggedSet = array_flip(array_map('intval', $taggedUserIds));
            $url = route('minutes-of-meeting.show', $mom->id);

            // Notify all roles (manager, staff), with personalized tag message for tagged participants
            $rows = [];
            foreach (self::getRecipientsByRole(['manager', 'staff']) as $user) {
                if ((int) $user->id === (int) $creatorId) {
                    continue;
                }

                $isTagged = isset($taggedSet[(int) $user->id]);

                $rows[] = [
                    'user_id' => $user->id,
                    'actor_id' => $creatorId,
                    'type' => $isTagged ? 'mom.tagged' : 'mom.created',
                    'title' => $isTagged ? 'Anda Di-tag di Minutes of Meeting' : 'Minutes of Meeting Baru',
                    'body' => $isTagged
                        ? "{$creatorName} men-tag Anda sebagai peserta pada MoM \"{$mom->topic}\" ({$projectName})"
                        : "{$creatorName} membuat MoM untuk project: {$projectName}",
                    'url' => $url,
                    'notifiable_type' => 'App\Models\MinutesOfMeeting',
                    'notifiable_id' => $mom->id,
                ];
            }

            return self::insertMany($rows);
        });
    }

    public static function notifyMomParticipantsTagged($mom, int $actorId, array $taggedUserIds, bool $isUpdate = false): int
    {
        return (int) self::guard('mom.tagged', function () use ($mom, $actorId, $taggedUserIds, $isUpdate) {
            $actor = User::find($actorId);
            $actorName = $actor?->name ?? 'User';
            $projectName = $mom->project?->project_name ?? '-';
            $uniqueIds = array_values(array_unique(array_filter(array_map('intval', $taggedUserIds))));

            if (empty($uniqueIds)) {
                return 0;
            }

            $url = route('minutes-of-meeting.show', $mom->id);
            $rows = [];

            foreach (User::whereIn('id', $uniqueIds)->get() as $user) {
                if ((int) $user->id === $actorId) {
                    continue;
                }

                $rows[] = [
                    'user_id' => $user->id,
                    'actor_id' => $actorId,
                    'type' => 'mom.tagged',
                    'title' => $isUpdate ? 'Anda Di-tag di Pembaruan MoM' : 'Anda Di-tag di Minutes of Meeting',
                    'body' => "{$actorName} men-tag Anda sebagai peserta pada MoM \"{$mom->topic}\" ({$projectName})",
                    'url' => $url,
                    'notifiable_type' => 'App\Models\MinutesOfMeeting',
                    'notifiable_id' => $mom->id,
                ];
            }

            return self::insertMany($rows);
        });
    }

    public static function notifyManagerReportSent(User $sender, array $managerIds, array $stats, ?string $note = null): int
    {
        return (int) self::guard('report.submitted', function () use ($sender, $managerIds, $stats, $note) {
            $managers = User::where('role', 'manager')
                ->whereIn('id', array_values(array_unique(array_map('intval', $managerIds))))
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
                ? $summary.' — Catatan: '.trim($note)
                : $summary;

            $url = route('manager-report');
            $rows = [];

            foreach ($managers as $manager) {
                if ((int) $manager->id === (int) $sender->id) {
                    continue;
                }

                $rows[] = [
                    'user_id' => $manager->id,
                    'actor_id' => $sender->id,
                    'type' => 'report.submitted',
                    'title' => 'Laporan Manager Baru',
                    'body' => $body,
                    'url' => $url,
                    'notifiable_type' => User::class,
                    'notifiable_id' => $sender->id,
                ];
            }

            return self::insertMany($rows);
        });
    }

    public static function notifyMomLeaveSubmitted(MomLeave $leave, int $requesterId): int
    {
        return (int) self::guard('mom_leave.submitted', function () use ($leave, $requesterId) {
            $requester = User::find($requesterId);
            $requesterName = $requester?->name ?? 'User';
            $dateLabel = $leave->meeting_date
                ? \Carbon\Carbon::parse($leave->meeting_date)->format('d-m-Y')
                : '-';

            $rows = [];
            foreach (self::getRecipientsByRole(['manager']) as $manager) {
                if ((int) $manager->id === (int) $requesterId) {
                    continue;
                }

                $rows[] = [
                    'user_id' => $manager->id,
                    'actor_id' => $requesterId,
                    'type' => 'mom_leave.submitted',
                    'title' => 'Pengajuan Izin MoM Baru',
                    'body' => "{$requesterName} mengajukan izin tidak mengikuti MoM tanggal {$dateLabel}",
                    'url' => route('mom-leave.index'),
                    'notifiable_type' => MomLeave::class,
                    'notifiable_id' => $leave->id,
                ];
            }

            return self::insertMany($rows);
        });
    }

    public static function notifyMomLeaveReviewed(MomLeave $leave): int
    {
        return (int) self::guard('mom_leave.reviewed', function () use ($leave) {
            $label = $leave->status === 'approved' ? 'disetujui' : 'ditolak';
            $reviewerName = User::find($leave->reviewed_by)?->name ?? 'Manager';

            return self::insertMany([[
                'user_id' => $leave->user_id,
                'actor_id' => $leave->reviewed_by,
                'type' => 'mom_leave.reviewed',
                'title' => 'Izin Tidak Mengikuti MoM '.ucfirst($label),
                'body' => "Pengajuan izin MoM Anda {$label} oleh {$reviewerName}".($leave->review_note ? ". Catatan: {$leave->review_note}" : ''),
                'url' => route('mom-leave.index'),
                'notifiable_type' => MomLeave::class,
                'notifiable_id' => $leave->id,
            ]]);
        });
    }

    public static function notifyTicketUpdated(Ticket $ticket, int $actorId): int
    {
        return (int) self::guard('ticket.updated', function () use ($ticket, $actorId) {
            if ((int) $ticket->created_by === (int) $actorId) {
                return 0;
            }

            $actorName = User::find($actorId)?->name ?? 'User';
            $statusLabel = $ticket->status_label;

            $rows = [[
                'user_id' => $ticket->created_by,
                'actor_id' => $actorId,
                'type' => 'ticket.updated',
                'title' => 'Tiket Diperbarui',
                'body' => "{$actorName} memperbarui tiket {$ticket->ticket_code} menjadi {$statusLabel}",
                'url' => route('ticket.index'),
                'notifiable_type' => Ticket::class,
                'notifiable_id' => $ticket->id,
            ]];

            if ($ticket->assigned_to && (int) $ticket->assigned_to !== (int) $actorId && (int) $ticket->assigned_to !== (int) $ticket->created_by) {
                $rows[] = [
                    'user_id' => $ticket->assigned_to,
                    'actor_id' => $actorId,
                    'type' => 'ticket.assigned',
                    'title' => 'Tiket Ditugaskan ke Anda',
                    'body' => "{$actorName} menugaskan tiket {$ticket->ticket_code} kepada Anda",
                    'url' => route('ticket.index'),
                    'notifiable_type' => Ticket::class,
                    'notifiable_id' => $ticket->id,
                ];
            }

            return self::insertMany($rows);
        });
    }

    private static function getRecipientsByRole(array $roles)
    {
        return User::whereIn('role', $roles)->get();
    }

    /** @var array<string, array<int, int>> */
    private static array $roleIdCache = [];

    /**
     * User ids for the given roles, cached for the current request because a
     * single action can dispatch several notifications.
     *
     * @param  array<int, string>  $roles
     * @return array<int, int>
     */
    private static function roleIds(array $roles): array
    {
        sort($roles);
        $key = implode(',', $roles);

        if (! isset(self::$roleIdCache[$key])) {
            self::$roleIdCache[$key] = array_map(
                'intval',
                User::whereIn('role', $roles)->pluck('id')->all()
            );
        }

        return self::$roleIdCache[$key];
    }

    /**
     * Latest notifications for a user, newest first with unread prioritised.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    public static function unreadFor(User $user, int $limit = 15, bool $onlyUnread = false)
    {
        $limit = max(1, min(50, $limit));

        $query = Notification::forUser($user->id)->with('actor');

        if ($onlyUnread) {
            $query->unread();
        } else {
            $query->orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END');
        }

        return $query
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (Notification $notification) => self::formatItem($notification));
    }

    public static function unreadCount(User $user): int
    {
        return Notification::forUser($user->id)->unread()->count();
    }

    /**
     * Shape a notification exactly like the web bell dropdown expects.
     *
     * @return array<string, mixed>
     */
    public static function formatItem(Notification $notification): array
    {
        $actorPhoto = $notification->actor && $notification->actor->photo
            ? url('/user-photo/'.basename($notification->actor->photo))
            : asset('media/avatars/blank.png');

        $target = $notification->resolveTarget();

        return [
            'id' => $notification->id,
            'type' => $notification->type,
            'title' => $notification->title,
            'body' => $notification->body,
            'url' => $target['url'],
            'has_target' => $target['has_target'],
            'target_available' => $target['target_available'],
            'read_at' => $notification->read_at,
            'created_at' => $notification->created_at,
            'actor' => [
                'id' => $notification->actor?->id,
                'name' => $notification->actor?->name ?? 'System',
                'photo' => $actorPhoto,
            ],
        ];
    }

    public static function markAsRead(Notification $notification): void
    {
        if ($notification->read_at === null) {
            $notification->markAsRead();
        }
    }

    public static function markAllAsRead(User $user): int
    {
        return Notification::forUser($user->id)->unread()->update(['read_at' => now()]);
    }
}
