<?php

namespace App\Models;

use App\Traits\CleansUpMediaFiles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Client extends Model
{
    use HasFactory, CleansUpMediaFiles;

    public static function cascadeMediaTargetsForIds(array $clientIds): array
    {
        if ($clientIds === []) {
            return [];
        }

        $projectIds = Project::withTrashed()
            ->whereIn('client_id', $clientIds)
            ->pluck('id')
            ->all();

        return Project::cascadeMediaTargetsForIds($projectIds);
    }
    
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
    
    public function projects()
    {
        return $this->hasMany(Project::class, 'client_id');
    }

    /**
     * Scope a query to only include active clients.
     */
    public function scopeActive(Builder $query)
    {
        return $query->where('status', 'active');
    }
}
