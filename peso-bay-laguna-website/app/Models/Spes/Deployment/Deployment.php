<?php

namespace App\Models\Spes\Deployment;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Spes\Core\Spes;
use App\Models\Spes\Core\SpesAvailment;

class Deployment extends Model
{
    use HasFactory;

    protected $table = 'deployment_tbl';
    protected $primaryKey = 'deployment_id';

    protected $fillable = [
        'spes_id',
        'availment_id',
        'org_id',
        'position_title',
        'department',
        'start_date',
        'end_date',
        'supervisor_name',
        'supervisor_contact',
        'work_schedule',
        'status',
    ];

    protected $casts = [
        'work_schedule' => 'array',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function spes()
    {
        return $this->belongsTo(Spes::class, 'spes_id', 'spes_id');
    }

    public function availment()
    {
        return $this->belongsTo(SpesAvailment::class, 'availment_id', 'availment_id');
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'org_id', 'org_id');
    }

    public function dtrRecords()
    {
        return $this->hasMany(SpesDtr::class, 'deployment_id', 'deployment_id');
    }

    public function payrolls()
    {
        return $this->hasMany(Payroll::class, 'deployment_id', 'deployment_id');
    }
}

