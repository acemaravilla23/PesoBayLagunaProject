<?php

namespace App\Models\Applicant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SpesInterview extends Model
{
    use HasFactory;

    protected $table = 'spes_interview_tbl';
    protected $primaryKey = 'interview_id';

    protected $fillable = [
        'applicant_id',
        'interviewee',
        'interview_batch',
        'interview_schedule',
        'interview_location',
        'interview_building',
        'interview_room',
        'results',
    ];

    protected $casts = [
        'interview_schedule' => 'datetime',
    ];

    public function applicant()
    {
        return $this->belongsTo(SpesNewApplicant::class, 'applicant_id', 'applicant_id');
    }
}

