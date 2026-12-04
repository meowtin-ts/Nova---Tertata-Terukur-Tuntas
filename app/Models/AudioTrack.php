<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AudioTrack extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'user_id',
        'title',
        'artist',
        'filename',
        'duration',
        'order',
    ];
    
    protected $casts = [
        'duration' => 'integer',
        'order' => 'integer',
    ];
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
