<?php

namespace App\Models\Spes\Deployment;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Spes\Core\Spes;

class SpesDtr extends Model
{
    use HasFactory;

    protected $table = 'spes_dtr_tbl';
    protected $primaryKey = 'dtr_id';

    protected $fillable = [
        'spes_id',
        'deployment_id',
        'day',
        'date_worked',
        'time_in_am',
        'time_out_am',
        'time_in_pm',
        'time_out_pm',
        'hours_worked',
        'late_minutes',
        'undertime_hours',
        'undertime_minutes',
        'status',
        'remarks',
    ];

    protected $casts = [
        'date_worked' => 'date',
        'hours_worked' => 'decimal:2',
        'undertime_hours' => 'decimal:2',
    ];

    public function spes()
    {
        return $this->belongsTo(Spes::class, 'spes_id', 'spes_id');
    }

    public function deployment()
    {
        return $this->belongsTo(Deployment::class, 'deployment_id', 'deployment_id');
    }
}

