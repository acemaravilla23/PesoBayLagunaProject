<?php

namespace App\Models\Spes\Personal;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FatherInfo extends Model
{
    use HasFactory;

    protected $table = 'father_info_tbl';
    protected $primaryKey = 'father_id';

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
        return $this->hasMany(BeneficiaryInfo::class, 'father_id', 'father_id');
    }
}

