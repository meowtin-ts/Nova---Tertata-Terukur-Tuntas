<?php

namespace App\Models;

use App\Traits\CleansUpMediaFiles;
use Illuminate\Database\Eloquent\Model;

class ProjectDocument extends Model
{
    use CleansUpMediaFiles;

    public static function mediaFileFields(): array
    {
        return [
            'file_path' => 'documents',
        ];
    }
     protected $fillable = [
        'project_id',
        'name',
        'file_path',
        'description',
     ];

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
