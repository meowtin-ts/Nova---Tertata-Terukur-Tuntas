<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Client extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'client_code',
        'client_name',
        'client_type',
        'pic_name',
        'email',
        'phone',
        'address',
        'status'
    ];
    
    /**
     * Scope a query to only include active clients.
     */
    public function scopeActive(Builder $query)
    {
        return $query->where('status', 'active');
    }
}
