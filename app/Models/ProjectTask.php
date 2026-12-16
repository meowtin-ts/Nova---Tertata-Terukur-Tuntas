<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectTask extends Model
{
    use HasFactory;
    
    protected $table = 'project_tasks';

    protected $fillable = [
        'project_id',
        'note',
        'status',
        'previous_status',
        'deadline',
        'phase',
        'nama',
        'updated_by',
        'user_id',
    ];

    protected $casts = [
        'deadline' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignees()
    {
        return $this->belongsToMany(User::class, 'project_task_user', 'project_task_id', 'user_id')
            ->withTimestamps();
    }

    /**
     * @return array<int, int>
     */
    public function assigneeIds(): array
    {
        $ids = $this->relationLoaded('assignees')
            ? $this->assignees->pluck('id')->all()
            : $this->assignees()->pluck('users.id')->all();

        if ($ids === [] && $this->user_id) {
            $ids[] = (int) $this->user_id;
        }

        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }

    public function assigneeNamesLabel(): string
    {
        $names = $this->relationLoaded('assignees')
            ? $this->assignees->pluck('name')->filter()->all()
            : [];

        if ($names === [] && $this->user?->name) {
            $names[] = $this->user->name;
        }

        return $names !== [] ? implode(', ', $names) : '-';
    }

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return ucfirst((string) ($this->status ?? 'planning'));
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

    public function getDisplayNameAttribute(): string
    {
        return (string) ($this->nama ?? $this->note ?? '-');
    }

    public function getAssigneeNamesLabelAttribute(): string
    {
        return $this->assigneeNamesLabel();
    }

    public function getDeadlineLabelAttribute(): string
    {
        return $this->deadline ? format_localized_date($this->deadline) : '-';
    }

    public function scopeVisibleTo($query, User $user, ?\Illuminate\Support\Collection $teamIds = null)
    {
        if ($user->role === 'staff') {
            return $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $user->id));
            });
        }

        if ($user->role === 'manager') {
            $teamIds ??= $user->teamMemberIdsWithSelf();

            return $query->where(function ($q) use ($user, $teamIds) {
                $q->whereIn('user_id', $teamIds)
                    ->orWhereHas('assignees', fn ($aq) => $aq->whereIn('users.id', $teamIds))
                    ->orWhereHas('project', fn ($pq) => $pq->where('created_by', $user->id));
            });
        }

        return $query;
    }
}
