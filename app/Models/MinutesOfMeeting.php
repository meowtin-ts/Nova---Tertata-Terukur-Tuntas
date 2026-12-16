<?php

namespace App\Models;

use App\Traits\CleansUpMediaFiles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class MinutesOfMeeting extends Model
{
    use HasFactory, CleansUpMediaFiles;

    public static function mediaFileFields(): array
    {
        return [
            'attachments' => [
                'folder' => 'minutes-of-meeting',
                'multiple' => true,
            ],
        ];
    }

    protected $fillable = [
        'project_id',
        'meeting_date',
        'meeting_time',
        'expiry_date',
        'location',
        'topic',
        'category',
        'participants',
        'discussion_result',
        'developer_tasks',
        'client_tasks',
        'attachments',
        'note',
        'created_by',
    ];

    protected $casts = [
        'meeting_date'    => 'date',
        'expiry_date'     => 'date',
        'developer_tasks' => 'array',
        'client_tasks'    => 'array',
        'attachments'     => 'array',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeVisibleTo($query, User $user, ?Collection $teamIds = null)
    {
        if ($user->role === 'staff') {
            return $query->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhereHas('project.project_task', function ($tq) use ($user) {
                        $tq->where('user_id', $user->id)
                            ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $user->id));
                    });
            });
        }

        if ($user->role === 'manager') {
            $teamIds ??= $user->teamMemberIdsWithSelf();

            return $query->where(function ($q) use ($user, $teamIds) {
                $q->whereIn('created_by', $teamIds)
                    ->orWhereHas('project', fn ($pq) => $pq->where('created_by', $user->id))
                    ->orWhereHas('project.project_task', function ($tq) use ($teamIds) {
                        $tq->whereIn('user_id', $teamIds)
                            ->orWhereHas('assignees', fn ($aq) => $aq->whereIn('users.id', $teamIds));
                    });
            });
        }

        return $query;
    }

    /**
     * Safely decode possibly double-encoded JSON arrays (legacy records).
     */
    public function getDeveloperTasksAttribute($value): array
    {
        return $this->decodeJsonArray($value);
    }

    public function getClientTasksAttribute($value): array
    {
        return $this->decodeJsonArray($value);
    }

    public function getAttachmentsAttribute($value): array
    {
        return $this->decodeJsonArray($value);
    }

    public function setParticipantsAttribute($value): void
    {
        $this->attributes['participants'] = is_array($value)
            ? json_encode(array_values($value), JSON_UNESCAPED_UNICODE)
            : $value;
    }

    public function getParticipantsAttribute($value): mixed
    {
        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed !== '' && ($trimmed[0] === '[' || $trimmed[0] === '"')) {
                $decoded = json_decode($trimmed, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    if (is_string($decoded)) {
                        return $decoded;
                    }
                    if (is_array($decoded)) {
                        return $decoded;
                    }
                }
            }
        }
        return $value;
    }

    private function decodeJsonArray($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (!is_string($value) || trim($value) === '') {
            return [];
        }
        $decoded = json_decode($value, true);
        if (is_string($decoded)) {
            $decoded = json_decode($decoded, true);
        }
        return is_array($decoded) ? $decoded : [];
    }

    public function isExpired(): bool
    {
        return $this->expiry_date && \Carbon\Carbon::parse($this->expiry_date)->isPast();
    }

    public function getMeetingDateLabelAttribute(): string
    {
        return $this->meeting_date ? format_localized_date($this->meeting_date) : '-';
    }

    public function getExpiryDateLabelAttribute(): string
    {
        return $this->expiry_date ? format_localized_date($this->expiry_date) : '-';
    }
}
