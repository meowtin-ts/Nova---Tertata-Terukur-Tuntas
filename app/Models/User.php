<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'manager_id',
        'photo',
        'pic_user'
    ];


    public function tasks()
    {
        return $this->hasMany(project_tasks::class, 'user_id');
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
        ];
    }
}
