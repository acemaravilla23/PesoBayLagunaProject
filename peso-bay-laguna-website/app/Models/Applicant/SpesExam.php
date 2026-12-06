<?php

namespace App\Models\Applicant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SpesExam extends Model
{
    use HasFactory;

    protected $table = 'spes_exam_tbl';
    protected $primaryKey = 'exam_id';

    protected $fillable = [
        'applicant_id',
        'examinee',
        'exam_batch',
        'exam_schedule',
        'exam_location',
        'exam_building',
        'exam_room',
        'results',
    ];

    protected $casts = [
        'exam_schedule' => 'datetime',
    ];

    public function applicant()
    {
        return $this->belongsTo(SpesNewApplicant::class, 'applicant_id', 'applicant_id');
    }
}

