<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class project_tasks extends Model
{
    protected $fillable = [
        'project_id',
        'note',
        'status',
        'deadline'
    ];


    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
