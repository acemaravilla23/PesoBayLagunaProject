<?php

namespace App\Models\Spes\Personal;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MotherInfo extends Model
{
    use HasFactory;

    protected $table = 'mother_info_tbl';
    protected $primaryKey = 'mother_id';

    public $timestamps = false;

    protected $fillable = [
        'firstname',
        'middle',
        'lastname',
        'suffix',
        'contact',
        'occupation',
    ];

    public function beneficiaries()
    {
        return $this->hasMany(BeneficiaryInfo::class, 'mother_id', 'mother_id');
    }
}

