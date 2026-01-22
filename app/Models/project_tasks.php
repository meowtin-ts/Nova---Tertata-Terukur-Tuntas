<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class project_tasks extends Model
{
    // Tambahkan ini jika nama tabel di DB adalah 'project_tasks'
    protected $table = 'project_tasks';

    protected $fillable = [
        'project_id',
        'note',
        'status',
        'deadline',
        'nama',
        'updated_by',
        'user_id',
    ];

    // Definisikan foreign key secara eksplisit karena nama model tidak standar
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
    // Di Model project_tasks.php
    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
