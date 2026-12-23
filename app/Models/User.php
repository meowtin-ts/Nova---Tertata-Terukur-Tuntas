<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\CleansUpMediaFiles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, CleansUpMediaFiles, HasApiTokens;

    public static function mediaFileFields(): array
    {
        return [
            'photo' => 'users',
            'banner' => 'banners',
        ];
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'google_id',
        'password',
        'role',
        'category',
        'manager_id',
        'photo',
        'photo_pos_x',
        'photo_pos_y',
        'photo_zoom',
        'banner',
        'banner_pos_x',
        'banner_pos_y',
        'banner_zoom',
        'pic_user'
    ];


    public function tasks()
    {
        return $this->hasMany(ProjectTask::class, 'user_id');
    }
    
    public function assignedTasks()
    {
        return $this->hasMany(ProjectTask::class, 'user_id');
    }
    
    public function createdProjects()
    {
        return $this->hasMany(Project::class, 'created_by');
    }
    
    public function audioTracks()
    {
        return $this->hasMany(AudioTrack::class, 'uploaded_by');
    }

    public function setting()
    {
        return $this->hasOne(UserSetting::class);
    }

    public function chatbotConversations()
    {
        return $this->hasMany(ChatbotConversation::class, 'user_id');
    }

    public function chatbotMessages()
    {
        return $this->hasMany(ChatbotMessage::class, 'user_id');
    }
    
    public function momLeaves()
    {
        return $this->hasMany(MomLeave::class, 'user_id');
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class, 'created_by');
    }

    public function projectMemberships()
    {
        return $this->hasMany(ProjectMember::class, 'user_id');
    }

    // Relasi untuk mendapatkan siapa Manager-nya si Staff
    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    // Relasi untuk mendapatkan daftar Staff di bawah Manager
    public function staff()
    {
        return $this->hasMany(User::class, 'manager_id');
    }

    // Cek apakah user ini adalah bawahan dari user tertentu
    public function isManagedBy($managerId)
    {
        return $this->manager_id === $managerId;
    }

    // Cek apakah user memiliki staff
    public function hasStaff()
    {
        return $this->staff()->count() > 0;
    }


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'photo_pos_x' => 'float',
            'photo_pos_y' => 'float',
            'photo_zoom' => 'float',
            'banner_pos_x' => 'float',
            'banner_pos_y' => 'float',
            'banner_zoom' => 'float',
        ];
    }

    public function photoUrl(): string
    {
        return $this->photo
            ? url('/user-photo/' . basename($this->photo))
            : asset('media/avatars/blank.png');
    }

    public function bannerUrl(): ?string
    {
        return $this->banner
            ? url('/user-banner/' . basename($this->banner))
            : null;
    }

    public function getPhotoUrlAttribute(): string
    {
        return $this->photoUrl();
    }

    public function getBannerUrlAttribute(): ?string
    {
        return $this->bannerUrl();
    }

    public const STAFF_CATEGORIES = ['frontend', 'backend', 'fullstack'];

    protected static function booted(): void
    {
        // New users start with the default permissions of their role.
        static::created(function (self $user) {
            app(\App\Services\PermissionService::class)->seedDefaultsFor($user);
        });
    }

    /**
     * Access control is per user: does this user own this permission?
     */
    public function hasPermission(string $permission): bool
    {
        if (! in_array($this->role, ['manager', 'staff'], true)) {
            return false;
        }

        return \Illuminate\Support\Facades\DB::table('user_permissions')
            ->where('user_id', $this->id)
            ->where('permission_key', $permission)
            ->exists();
    }

    public function getRoleLabelAttribute(): string
    {
        return ucfirst((string) ($this->role ?? 'staff'));
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'frontend' => 'Frontend',
            'backend' => 'Backend',
            'fullstack' => 'Fullstack',
            default => '-',
        };
    }

    public function getCategoryBadgeClassAttribute(): string
    {
        return match ($this->category) {
            'frontend' => 'badge-light-info',
            'backend' => 'badge-light-warning',
            'fullstack' => 'badge-light-success',
            default => 'badge-light-dark',
        };
    }

    public function getCreatedAtLabelAttribute(): string
    {
        return $this->created_at ? format_localized_date($this->created_at) : '-';
    }

    public function getPhotoStyleAttribute(): string
    {
        return $this->photoStyle();
    }

    public function getBannerStyleAttribute(): string
    {
        return $this->bannerStyle();
    }

    public function getRoleBadgeClassAttribute(): string
    {
        return match ($this->role ?? 'staff') {
            'manager' => 'badge-light-success',
            'staff' => 'badge-light-primary',
            default => 'badge-light-dark',
        };
    }

    /**
     * Resolve IDs of the manager and all staff members reporting to them.
     */
    public function teamMemberIdsWithSelf(): \Illuminate\Support\Collection
    {
        return static::query()
            ->where('manager_id', $this->id)
            ->pluck('id')
            ->push($this->id);
    }

    public function photoStyle(): string
    {
        return $this->buildMediaStyle($this->photo_pos_x, $this->photo_pos_y, $this->photo_zoom);
    }

    public function bannerStyle(): string
    {
        return $this->buildMediaStyle($this->banner_pos_x, $this->banner_pos_y, $this->banner_zoom);
    }

    private function buildMediaStyle($x, $y, $zoom): string
    {
        $px = max(0, min(100, (float) ($x ?? 50)));
        $py = max(0, min(100, (float) ($y ?? 50)));
        $sc = max(1, min(3, (float) ($zoom ?? 1)));

        return sprintf(
            'object-position: %.2F%% %.2F%%; transform: scale(%.2F); transform-origin: %.2F%% %.2F%%;',
            $px,
            $py,
            $sc,
            $px,
            $py
        );
    }
}
