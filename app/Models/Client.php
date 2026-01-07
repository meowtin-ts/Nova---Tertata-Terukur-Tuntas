<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
