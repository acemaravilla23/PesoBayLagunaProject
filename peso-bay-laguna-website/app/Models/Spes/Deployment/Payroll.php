<?php

namespace App\Models\Spes\Deployment;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Spes\Core\Spes;

class Payroll extends Model
{
    use HasFactory;

    protected $table = 'payroll_tbl';
    protected $primaryKey = 'payroll_id';

    protected $fillable = [
        'period_id',
        'spes_id',
        'deployment_id',
        'days_worked',
        'hours_worked',
        'hourly_rate',
        'gross_pay',
        'late_deductions',
        'undertime_deductions',
        'other_deductions',
        'total_deductions',
        'net_pay',
        'payment_method',
        'bank_name',
        'account_number',
        'payment_date',
        'payment_status',
        'remarks',
    ];

    protected $casts = [
        'hours_worked' => 'decimal:2',
        'hourly_rate' => 'decimal:2',
        'gross_pay' => 'decimal:2',
        'late_deductions' => 'decimal:2',
        'undertime_deductions' => 'decimal:2',
        'other_deductions' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'net_pay' => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function period()
    {
        return $this->belongsTo(PayrollPeriod::class, 'period_id', 'period_id');
    }

    public function spes()
    {
        return $this->belongsTo(Spes::class, 'spes_id', 'spes_id');
    }

    public function deployment()
    {
        return $this->belongsTo(Deployment::class, 'deployment_id', 'deployment_id');
    }
}

