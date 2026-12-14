<?php

namespace App\Models;

use App\Traits\CleansUpMediaFiles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AudioTrack extends Model
{
    use HasFactory, CleansUpMediaFiles;

    public static function mediaFileFields(): array
    {
        return [
            [
                'columns' => ['path', 'filename'],
                'folder' => 'audio',
                'disk_column' => 'disk',
            ],
        ];
    }
    
    protected $fillable = [
        'title',
        'filename',
        'path',
        'disk',
        'sort_order',
        'is_active',
        'uploaded_by',
    ];
    
    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];
    
    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
