<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    public const ACTIONS = [
        'create',
        'update',
        'delete',
        'upload',
        'replace_file',
        'delete_file',
        'login',
        'logout',
        'setting_change',
    ];

    protected $fillable = [
        'user_id',
        'actor_name',
        'actor_role',
        'action',
        'subject_type',
        'subject_id',
        'subject_label',
        'project_id',
        'description',
        'old_values',
        'new_values',
        'ip',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'subject_id' => 'integer',
        'project_id' => 'integer',
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Append-only audit trail: block updates and deletes through Eloquent.
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id')->withTrashed();
    }

    public function moduleKey(): string
    {
        if (in_array($this->action, ['login', 'logout'], true)) {
            return 'auth';
        }

        return match ($this->subject_type) {
            Project::class => 'project',
            Client::class => 'client',
            MinutesOfMeeting::class => 'mom',
            ProjectTask::class => 'task',
            ProjectDocument::class => 'document',
            User::class => 'user',
            AudioTrack::class => 'audio',
            AppSetting::class, UserSetting::class => 'setting',
            default => 'system',
        };
    }

    public function formattedWib(?string $locale = null): string
    {
        if (!$this->created_at) {
            return '-';
        }

        $activeLocale = in_array($locale, ['id', 'en', 'su'], true) ? $locale : app()->getLocale();
        $wib = Carbon::parse($this->created_at)->setTimezone('Asia/Jakarta');

        if ($activeLocale === 'en') {
            return $wib->locale('en')->translatedFormat('d M Y, H:i:s') . ' WIB';
        }

        return $wib->locale('id')->translatedFormat('d M Y, H:i:s') . ' WIB';
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        // RBAC: view_activity_logs grants full audit log visibility (like Discord's View Audit Log).
        if (! $user->hasPermission('view_activity_logs')) {
            return $query->whereRaw('1 = 0');
        }

        return $query;

        $teamIds = User::where('manager_id', $user->id)
            ->pluck('id')
            ->push($user->id)
            ->unique()
            ->values()
            ->all();

        $scopedProjectIds = Project::withTrashed()
            ->where(function ($q) use ($user, $teamIds) {
                $q->where('created_by', $user->id)
                    ->orWhereHas('project_task', function ($tq) use ($teamIds) {
                        $tq->whereIn('user_id', $teamIds)
                            ->orWhereHas('assignees', fn ($aq) => $aq->whereIn('users.id', $teamIds));
                    });
            })
            ->pluck('id')
            ->unique()
            ->values()
            ->all();

        return $query
            // Manager cannot see system settings, clients, or user-management logs.
            ->where('activity_logs.action', '!=', 'setting_change')
            ->where(function (Builder $q) {
                $q->whereNull('activity_logs.subject_type')
                    ->orWhereNotIn('activity_logs.subject_type', [AppSetting::class, Client::class]);
            })
            ->where(function (Builder $q) {
                $q->whereNull('activity_logs.subject_type')
                    ->orWhere('activity_logs.subject_type', '!=', User::class)
                    ->orWhere(function (Builder $uq) {
                        $uq->where('activity_logs.subject_type', User::class)
                            ->whereNotIn('activity_logs.action', ['create', 'delete'])
                            ->whereColumn('activity_logs.user_id', 'activity_logs.subject_id');
                    });
            })
            ->where(function (Builder $q) use ($scopedProjectIds, $teamIds) {
                if ($scopedProjectIds !== []) {
                    $q->whereIn('activity_logs.project_id', $scopedProjectIds);
                }

                $q->orWhere(function (Builder $teamQ) use ($teamIds) {
                    $teamQ->whereNull('activity_logs.project_id')
                        ->whereIn('activity_logs.user_id', $teamIds)
                        ->whereIn('activity_logs.subject_type', [
                            AudioTrack::class,
                            User::class,
                            UserSetting::class,
                        ]);
                });
            });
    }
}
