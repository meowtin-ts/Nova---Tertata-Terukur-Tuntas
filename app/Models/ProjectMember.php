<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectMember extends Model
{
    use HasFactory;

    public const PROJECT_ROLES = [
        'lead' => 'Project Lead',
        'developer' => 'Developer',
        'designer' => 'Designer',
        'qa' => 'Quality Assurance',
        'analyst' => 'Analyst',
        'other' => 'Lainnya',
    ];

    protected $fillable = [
        'project_id',
        'user_id',
        'role',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getRoleLabelAttribute(): string
    {
        return self::PROJECT_ROLES[$this->role] ?? 'Anggota';
    }

    public function getRoleBadgeClassAttribute(): string
    {
        return match ($this->role) {
            'lead' => 'badge-light-primary',
            'developer' => 'badge-light-info',
            'designer' => 'badge-light-success',
            'qa' => 'badge-light-warning',
            'analyst' => 'badge-light-dark',
            default => 'badge-light',
        };
    }
}
