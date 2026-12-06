<?php

namespace App\Models\General;

use Illuminate\Database\Eloquent\Model;
use App\Models\Spes\Core\Spes;
use App\Models\Applicant\SpesNewApplicant;
use App\Models\Spes\Core\SpesBatch;

class SpesDocument extends Model
{
    protected $table = 'spes_document_tbl';
    protected $primaryKey = 'spes_document_id';
    public $timestamps = true;

    protected $fillable = [
        'spes_batch_id',
        'spes_id',
        'applicant_id',
        'availment_id',
        'document_type',
        'captured_document',
        'processed_document',
        'confidence_score',
        'status',
        'results',
        'reason',
    ];

    public function spes()
    {
        return $this->belongsTo(Spes::class, 'spes_id', 'spes_id');
    }

    public function applicant()
    {
        return $this->belongsTo(SpesNewApplicant::class, 'applicant_id', 'applicant_id');
    }

    public function batch()
    {
        return $this->belongsTo(SpesBatch::class, 'spes_batch_id', 'spes_batch_id');
    }
}
