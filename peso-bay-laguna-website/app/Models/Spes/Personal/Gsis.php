<?php

namespace App\Models\Spes\Personal;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Gsis extends Model
{
    use HasFactory;

    protected $table = 'gsis_tbl';
    protected $primaryKey = 'gsis_id';

    public $timestamps = false;

    protected $fillable = [
        'firstname',
        'middle',
        'lastname',
        'suffix',
        'relationship',
    ];

    public function beneficiaries()
    {
        return $this->hasMany(BeneficiaryInfo::class, 'gsis_id', 'gsis_id');
    }
}

