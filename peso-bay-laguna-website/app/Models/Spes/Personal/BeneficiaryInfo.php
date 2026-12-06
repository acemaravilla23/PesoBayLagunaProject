<?php

namespace App\Models\Spes\Personal;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BeneficiaryInfo extends Model
{
    use HasFactory;

    protected $table = 'beneficiary_info_tbl';
    protected $primaryKey = 'beneficiary_id';

    public $timestamps = false;

    protected $fillable = [
        'gsis_id',
        'father_id',
        'mother_id',
        'beneficiary_status',
    ];

    public function gsis()
    {
        return $this->belongsTo(Gsis::class, 'gsis_id', 'gsis_id');
    }

    public function father()
    {
        return $this->belongsTo(FatherInfo::class, 'father_id', 'father_id');
    }

    public function mother()
    {
        return $this->belongsTo(MotherInfo::class, 'mother_id', 'mother_id');
    }

    public function spesInfo()
    {
        return $this->hasOne(\App\Models\Spes\Core\SpesInfo::class, 'beneficiary_id', 'beneficiary_id');
    }
}

