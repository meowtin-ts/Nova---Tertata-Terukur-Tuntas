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

    public function getAudioUrlAttribute(): string
    {
        return url('/audio/' . basename((string) $this->filename));
    }

    public function toApiArray(bool $includeActive = false): array
    {
        $data = [
            'id' => $this->id,
            'title' => $this->title,
            'filename' => $this->filename,
            'sort_order' => $this->sort_order,
        ];

        if ($includeActive) {
            $data['is_active'] = $this->is_active;
        }

        $data['url'] = url('/audio/' . basename($this->filename));
        $data['stream_url'] = url('/api/v1/audio-tracks/' . $this->id . '/stream');

        return $data;
    }
}
