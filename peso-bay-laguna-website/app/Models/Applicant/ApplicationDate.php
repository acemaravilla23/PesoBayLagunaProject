<?php

namespace App\Models\Applicant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Spes\Core\SpesBatch;

class ApplicationDate extends Model
{
    use HasFactory;

    protected $table = 'application_date_tbl';
    protected $primaryKey = 'application_date_id';

    protected $fillable = [
        'spes_batch_id',
        'batch',
        'district',
        'application_date_from',
        'application_date_to',
        'status',
    ];

    protected $casts = [
        'application_date_from' => 'date',
        'application_date_to' => 'date',
    ];

    public function spesBatch()
    {
        return $this->belongsTo(SpesBatch::class, 'spes_batch_id', 'spes_batch_id');
    }
}

