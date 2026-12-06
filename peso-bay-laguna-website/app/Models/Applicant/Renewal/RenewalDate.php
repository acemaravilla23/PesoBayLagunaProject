<?php

namespace App\Models\Applicant\Renewal;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Spes\Core\SpesBatch;

class RenewalDate extends Model
{
    use HasFactory;

    protected $table = 'renewal_date_tbl';
    protected $primaryKey = 'renewal_date_id';

    protected $fillable = [
        'spes_batch_id',
        'batch',
        'district',
        'renewal_date_from',
        'renewal_date_to',
        'status',
    ];

    protected $casts = [
        'renewal_date_from' => 'date',
        'renewal_date_to' => 'date',
    ];

    public function spesBatch()
    {
        return $this->belongsTo(SpesBatch::class, 'spes_batch_id', 'spes_batch_id');
    }
}

