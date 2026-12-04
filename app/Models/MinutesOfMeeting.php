<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MinutesOfMeeting extends Model
{
    use HasFactory;
    protected $fillable = [
        'project_id',
        'meeting_date',
        'meeting_time',
        'location',
        'topic',
        'participants',
        'discussion_result',
        'developer_tasks',
        'client_tasks',
        'attachments',
        'note',
        'created_by',
    ];

    protected $casts = [
        'meeting_date' => 'date',
        'participants' => 'array',
        'developer_tasks' => 'array',
        'client_tasks' => 'array',
        'attachments' => 'array',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
