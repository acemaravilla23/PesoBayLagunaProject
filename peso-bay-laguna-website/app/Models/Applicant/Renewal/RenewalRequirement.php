<?php

namespace App\Models\Applicant\Renewal;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Spes\Core\Spes;

class RenewalRequirement extends Model
{
    use HasFactory;

    protected $table = 'renewal_requirement_tbl';
    protected $primaryKey = 'spes_requirement_id';

    protected $fillable = [
        'spes_id',
        'renewal_folder1_id',
        'renewal_folder1_status',
        'renewal_folder2_id',
        'renewal_folder2_status',
        'renewal_folder3_id',
        'renewal_folder3_status',
        'renewal_folder4_id',
        'renewal_folder4_status',
        'due_date',
    ];

    protected $casts = [
        'due_date' => 'datetime',
    ];

    public function spes()
    {
        return $this->belongsTo(Spes::class, 'spes_id', 'spes_id');
    }

    public function folder1()
    {
        return $this->belongsTo(RenewalFolder1::class, 'renewal_folder1_id', 'renewal_folder1_id');
    }

    public function folder2()
    {
        return $this->belongsTo(RenewalFolder2::class, 'renewal_folder2_id', 'renewal_folder2_id');
    }

    public function folder3()
    {
        return $this->belongsTo(RenewalFolder3::class, 'renewal_folder3_id', 'renewal_folder3_id');
    }

    public function folder4()
    {
        return $this->belongsTo(RenewalFolder4::class, 'renewal_folder4_id', 'renewal_folder4_id');
    }
}

