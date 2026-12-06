<?php

namespace App\Models\Spes\Deployment;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Spes\Core\SpesBatch;

class PayrollPeriod extends Model
{
    use HasFactory;

    protected $table = 'payroll_period_tbl';
    protected $primaryKey = 'period_id';

    protected $fillable = [
        'spes_batch_id',
        'period_name',
        'period_type',
        'start_date',
        'end_date',
        'cutoff_date',
        'release_date',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'cutoff_date' => 'date',
        'release_date' => 'date',
    ];

    public function spesBatch()
    {
        return $this->belongsTo(SpesBatch::class, 'spes_batch_id', 'spes_batch_id');
    }

    public function payrolls()
    {
        return $this->hasMany(Payroll::class, 'period_id', 'period_id');
    }
}

