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

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeVisibleTo($query, User $user, ?\Illuminate\Support\Collection $teamIds = null)
    {
        if ($user->role === 'staff') {
            return $query->where('user_id', $user->id);
        }

        if ($user->role === 'manager') {
            $teamIds ??= $user->teamMemberIdsWithSelf();

            return $query->where(function ($q) use ($user, $teamIds) {
                $q->whereIn('user_id', $teamIds)
                    ->orWhereHas('project', fn ($pq) => $pq->where('created_by', $user->id));
            });
        }

        return $query;
    }
}
