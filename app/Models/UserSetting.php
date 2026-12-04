<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'theme',
        'language',
        'notifications_enabled',
        'email_notifications',
        'music_enabled',
        'music_volume',
        'sidebar_collapsed',
        'timezone',
        'date_format',
        'items_per_page',
    ];

    protected $casts = [
        'notifications_enabled' => 'boolean',
        'email_notifications' => 'boolean',
        'music_enabled' => 'boolean',
        'music_volume' => 'float',
        'sidebar_collapsed' => 'boolean',
        'items_per_page' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function defaults(): array
    {
        return [
            'theme' => 'light',
            'language' => 'id',
            'notifications_enabled' => true,
            'email_notifications' => true,
            'music_enabled' => false,
            'music_volume' => 0.45,
            'sidebar_collapsed' => false,
            'timezone' => 'Asia/Jakarta',
            'date_format' => 'D MMM YYYY',
            'items_per_page' => 10,
        ];
    }
}
