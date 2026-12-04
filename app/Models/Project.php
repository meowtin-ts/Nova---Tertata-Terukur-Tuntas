<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Mass assignable fields
     */
    protected $fillable = [
        'project_code',
        'project_name',
        'client_id',
        'description',
        'start_date',
        'end_date',
        'status',
        'phase',
        'project_type',
        'priority',
        'progress',
        'contract_number',
        'contract_value',
        'wbs_code',
        'pic_internal',
        'pic_client',
        'risk_level',
        'is_active',
        'created_by',
        'updated_by',
    ];

    /**
     * Cast attributes
     */
    protected $casts = [
        'start_date'     => 'date',
        'end_date'       => 'date',
        'contract_value' => 'decimal:2',
        'progress'       => 'integer',
        'is_active'      => 'boolean',
    ];

    /* =========================
       RELATIONSHIPS
    ========================== */

    // Di dalam file Model
    public function creator() // Saya sarankan pakai nama 'creator' agar tidak bentrok dengan nama kolom
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    /**
     * Project belongs to Client
     */
    public function client()
    {
        return $this->belongsTo(Client::class);
    }



    /**
     * Project has many Project Tasks
     */
    public function project_task()
    {
        return $this->hasMany(ProjectTask::class);
    }

    /**
     * Project has many Minutes of Meeting
     */
    public function minutesOfMeetings()
    {
        return $this->hasMany(MinutesOfMeeting::class);
    }

    /**
     * Project documents (KAK, Kontrak, BAST, Laporan)
     */
    public function documents()
    {
        return $this->hasMany(ProjectDocument::class);
    }

    /* =========================
       SCOPES
    ========================== */

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeRunning($query)
    {
        return $query->where('status', 'running');
    }

    /* =========================
       ACCESSORS
    ========================== */

    public function getStatusLabelAttribute()
    {
        return match ($this->status) {
            'planning'  => 'Perencanaan',
            'running'   => 'Berjalan',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default     => '-',
        };
    }

    public function getPhaseLabelAttribute()
    {
        return match ($this->phase) {
            'pra'          => 'Pra Proyek',
            'pelaksanaan'  => 'Pelaksanaan',
            'pasca'        => 'Pasca Proyek',
            default        => '-',
        };
    }
}
