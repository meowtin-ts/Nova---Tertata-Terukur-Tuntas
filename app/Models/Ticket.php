<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    public const TYPES = ['issue', 'request'];

    public const PRIORITIES = ['low', 'medium', 'high', 'urgent'];

    public const STATUSES = ['open', 'in_progress', 'resolved', 'closed'];

    protected $fillable = [
        'ticket_code',
        'title',
        'description',
        'type',
        'priority',
        'status',
        'project_id',
        'created_by',
        'assigned_to',
        'resolution_note',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function scopeVisibleTo($query, User $user)
    {
        if ($user->hasPermission('manage_tickets')) {
            return $query;
        }

        return $query->where(function ($q) use ($user) {
            $q->where('created_by', $user->id)
                ->orWhere('assigned_to', $user->id);
        });
    }

    public static function nextCode(): string
    {
        $year = now()->format('Y');
        $count = static::query()->where('ticket_code', 'like', "TKT-{$year}-%")->count();

        do {
            $count++;
            $code = sprintf('TKT-%s-%04d', $year, $count);
        } while (static::query()->where('ticket_code', $code)->exists());

        return $code;
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'request' ? 'Permintaan' : 'Masalah';
    }

    public function getTypeBadgeClassAttribute(): string
    {
        return $this->type === 'request' ? 'badge-light-info' : 'badge-light-danger';
    }

    public function getPriorityLabelAttribute(): string
    {
        return match ($this->priority) {
            'low' => 'Rendah',
            'high' => 'Tinggi',
            'urgent' => 'Mendesak',
            default => 'Sedang',
        };
    }

    public function getPriorityBadgeClassAttribute(): string
    {
        return match ($this->priority) {
            'low' => 'badge-light-primary',
            'high' => 'badge-light-warning',
            'urgent' => 'badge-light-danger',
            default => 'badge-light-info',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'in_progress' => 'Diproses',
            'resolved' => 'Selesai',
            'closed' => 'Ditutup',
            default => 'Terbuka',
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'in_progress' => 'badge-light-info',
            'resolved' => 'badge-light-success',
            'closed' => 'badge-light-dark',
            default => 'badge-light-warning',
        };
    }
}
