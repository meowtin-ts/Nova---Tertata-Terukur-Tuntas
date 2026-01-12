<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
<<<<<<< HEAD
=======
use Illuminate\Database\Eloquent\Builder;
>>>>>>> 9aff2a33ed5bd6ccb884246ac6ba1c6183586037

class Client extends Model
{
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
<<<<<<< HEAD
=======

    /**
     * Scope a query to only include active clients.
     */
    public function scopeActive(Builder $query)
    {
        return $query->where('status', 'active');
    }
>>>>>>> 9aff2a33ed5bd6ccb884246ac6ba1c6183586037
}
