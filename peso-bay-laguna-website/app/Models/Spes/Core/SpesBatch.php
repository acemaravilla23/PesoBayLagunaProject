<?php

namespace App\Models\Spes\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class SpesBatch extends Model
{
    use HasFactory;

    protected $table = 'spes_batch_tbl';
    protected $primaryKey = 'spes_batch_id';

    protected $fillable = [
        'spes_batch',
        'start_date',
        'end_date',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function spesStudents()
    {
        return $this->hasMany(Spes::class, 'spes_batch_id', 'spes_batch_id');
    }

    public function payrollPeriods()
    {
        return $this->hasMany(\App\Models\Spes\Deployment\PayrollPeriod::class, 'spes_batch_id', 'spes_batch_id');
    }

    public function applicationDates()
    {
        return $this->hasMany(\App\Models\Applicant\ApplicationDate::class, 'spes_batch_id', 'spes_batch_id');
    }

    public function renewalDates()
    {
        return $this->hasMany(\App\Models\Applicant\Renewal\RenewalDate::class, 'spes_batch_id', 'spes_batch_id');
    }

    public function announcements()
    {
        return $this->hasMany(\App\Models\General\Announcement::class, 'spes_batch_id', 'spes_batch_id');
    }

    public function documents()
    {
        return $this->hasMany(\App\Models\General\SpesDocument::class, 'spes_batch_id', 'spes_batch_id');
    }
}

