<?php

namespace App\Models\Spes\Availment;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Spes\Core\Spes;
use App\Models\Spes\Core\SpesBatch;

class SecondAvailment extends Model
{
    use HasFactory;

    protected $table = '2nd_availment_tbl';
    protected $primaryKey = '2nd_availment_id';

    protected $fillable = [
        'spes_id',
        'spes_batch_id',
        'avail_from',
        'avail_to',
        'status',
    ];

    protected $casts = [
        'avail_from' => 'date',
        'avail_to' => 'date',
    ];

    public function spes()
    {
        return $this->belongsTo(Spes::class, 'spes_id', 'spes_id');
    }

    public function spesBatch()
    {
        return $this->belongsTo(SpesBatch::class, 'spes_batch_id', 'spes_batch_id');
    }
}

