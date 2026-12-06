<?php

namespace App\Models\Applicant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Spes\Core\SpesInfo;
use App\Models\Spes\Core\SpesBatch;
use App\Models\General\SpesDocument;



class SpesNewApplicant extends Model
{
    use HasFactory;

    protected $table = 'spes_new_applicant_tbl';
    protected $primaryKey = 'applicant_id';

    protected $fillable = [
        'spes_info_id',
        'requirement_status',
        'exam_status',
        'interview_status',
        'classification',
        'spes_batch_id',
        'batch',
        'district',
        'status',
    ];

    public function spesInfo()
    {
        return $this->belongsTo(SpesInfo::class, 'spes_info_id', 'spes_info_id');
    }

    public function spesBatch()
    {
        return $this->belongsTo(SpesBatch::class, 'spes_batch_id', 'spes_batch_id');
    }

    public function exam()
    {
        return $this->hasOne(SpesExam::class, 'applicant_id', 'applicant_id');
    }

    public function interview()
    {
        return $this->hasOne(SpesInterview::class, 'applicant_id', 'applicant_id');
    }

    public function requirement()
    {
        return $this->hasOne(\App\Models\Applicant\Requirements\SpesRequirement::class, 'applicant_id', 'applicant_id');
    }

    public function documents()
    {
        return $this->hasMany(SpesDocument::class, 'applicant_id', 'applicant_id');
    }
}

