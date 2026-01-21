<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class project_tasks extends Model
{
    protected $table = 'project_tasks';
    protected $fillable = [
        'project_id',
        'note',
        'status',
        'deadline',
        'phase',
        'nama'
    ];


    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
