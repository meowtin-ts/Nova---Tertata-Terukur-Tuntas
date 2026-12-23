<?php

namespace App\Models;

use App\Traits\CleansUpMediaFiles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, SoftDeletes, CleansUpMediaFiles;

    public static function cascadeMediaTargetsForIds(array $projectIds): array
    {
        if ($projectIds === []) {
            return [];
        }

        $targets = [];

        ProjectDocument::query()
            ->whereIn('project_id', $projectIds)
            ->select(['id', 'file_path'])
            ->cursor()
            ->each(function (ProjectDocument $doc) use (&$targets) {
                if (is_string($doc->file_path) && $doc->file_path !== '') {
                    $targets[] = [
                        'path' => $doc->file_path,
                        'folder' => 'documents',
                        'disk' => null,
                    ];
                }
            });

        MinutesOfMeeting::query()
            ->whereIn('project_id', $projectIds)
            ->select(['id', 'attachments'])
            ->cursor()
            ->each(function (MinutesOfMeeting $mom) use (&$targets) {
                foreach ($mom->attachments as $attachment) {
                    if (is_string($attachment) && $attachment !== '') {
                        $targets[] = [
                            'path' => $attachment,
                            'folder' => 'minutes-of-meeting',
                            'disk' => null,
                        ];
                    }
                }
            });

        return $targets;
    }

    /**
     * Mass assignable fields
     */
    protected $fillable = [
        'project_code',
        'project_name',
        'client_id',
        'description',
        'start_date',
        'end_date',
        'status',
        'phase',
        'project_type',
        'priority',
        'progress',
        'contract_number',
        'contract_value',
        'wbs_code',
        'pic_internal',
        'pic_client',
        'risk_level',
        'is_active',
        'created_by',
        'updated_by',
    ];

    /**
     * Cast attributes
     */
    protected $casts = [
        'start_date'     => 'date',
        'end_date'       => 'date',
        'contract_value' => 'decimal:2',
        'progress'       => 'integer',
        'is_active'      => 'boolean',
    ];

    /* =========================
       RELATIONSHIPS
    ========================== */

    // Di dalam file Model
    public function creator() // Saya sarankan pakai nama 'creator' agar tidak bentrok dengan nama kolom
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    /**
     * Project belongs to Client
     */
    public function client()
    {
        return $this->belongsTo(Client::class);
    }



    /**
     * Project has many Project Tasks
     */
    public function project_task()
    {
        return $this->hasMany(ProjectTask::class);
    }

    /**
     * Project has many Minutes of Meeting
     */
    public function minutesOfMeetings()
    {
        return $this->hasMany(MinutesOfMeeting::class);
    }

    /**
     * Project members (anggota project beserta role-nya).
     */
    public function members()
    {
        return $this->hasMany(ProjectMember::class);
    }

    /**
     * Project documents (KAK, Kontrak, BAST, Laporan)
     */
    public function documents()
    {
        return $this->hasMany(ProjectDocument::class);
    }

    /* =========================
       SCOPES
    ========================== */

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeRunning($query)
    {
        return $query->where('status', 'running');
    }

    public function scopeSearch($query, string $search, string $like = 'LIKE')
    {
        if ($search === '') {
            return $query;
        }

        return $query->where(function ($q) use ($search, $like) {
            $q->where('project_name', $like, "%{$search}%")
                ->orWhere('project_code', $like, "%{$search}%")
                ->orWhere('project_type', $like, "%{$search}%")
                ->orWhere('status', $like, "%{$search}%")
                ->orWhere('phase', $like, "%{$search}%")
                ->orWhereHas('client', fn ($cq) => $cq->where('client_name', $like, "%{$search}%"))
                ->orWhereHas('creator', fn ($uq) => $uq->where('name', $like, "%{$search}%"));
        });
    }

    public function scopeVisibleTo($query, User $user, ?\Illuminate\Support\Collection $teamIds = null)
    {
        if ($user->role === 'staff') {
            return $query->where(function ($q) use ($user) {
                $q->whereHas('project_task', function ($tq) use ($user) {
                    $tq->where('user_id', $user->id)
                        ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $user->id));
                });
                $q->orWhereHas('members', fn ($mq) => $mq->where('user_id', $user->id));
                if ($user->manager_id) {
                    $q->orWhere('created_by', $user->manager_id);
                }
            });
        }

        if ($user->role === 'manager') {
            $teamIds ??= $user->teamMemberIdsWithSelf();

            return $query->where(function ($q) use ($user, $teamIds) {
                $q->where('created_by', $user->id)
                    ->orWhereHas('project_task', function ($tq) use ($teamIds) {
                        $tq->whereIn('user_id', $teamIds)
                            ->orWhereHas('assignees', fn ($aq) => $aq->whereIn('users.id', $teamIds));
                    })
                    ->orWhereHas('members', fn ($mq) => $mq->whereIn('user_id', $teamIds));
            });
        }

        return $query;
    }

    /* =========================
       ACCESSORS
    ========================== */

    public function getStatusLabelAttribute(): string
    {
        return ucfirst((string) ($this->status ?? 'planning'));
    }

    public function getPhaseLabelAttribute(): string
    {
        return ucfirst((string) ($this->phase ?? 'pra'));
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status ?? 'planning') {
            'planning' => 'badge-light-primary',
            'running' => 'badge-light-info',
            'completed' => 'badge-light-success',
            'cancelled' => 'badge-light-danger',
            default => 'badge-light-dark',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status ?? 'planning') {
            'planning' => 'primary',
            'running' => 'info',
            'completed' => 'success',
            'cancelled' => 'danger',
            default => 'secondary',
        };
    }

    public function getProgressPercentAttribute(): int
    {
        return max(0, min(100, (int) ($this->progress ?? 0)));
    }

    public function getDescriptionHtmlAttribute(): string
    {
        $description = $this->description ?? '';

        return filled($description) ? nl2br(e($description)) : '';
    }

    public function getStartDateLabelAttribute(): string
    {
        return $this->start_date ? format_localized_date($this->start_date) : '-';
    }

    public function getEndDateLabelAttribute(): string
    {
        return $this->end_date ? format_localized_date($this->end_date) : '-';
    }
}
