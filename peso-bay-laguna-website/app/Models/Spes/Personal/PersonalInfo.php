<?php

namespace App\Models\Spes\Personal;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PersonalInfo extends Model
{
    use HasFactory;

    protected $table = 'personal_info_tbl';
    protected $primaryKey = 'personal_id';

    public $timestamps = false;

    protected $fillable = [
        'profile_pic',
        'firstname',
        'middle',
        'lastname',
        'suffix',
        'sex',
        'birthdate',
        'birthplace',
        'age',
        'citizenship',
        'civil_status',
    ];

    protected $casts = [
        'birthdate' => 'date',
    ];

    public function spesInfo()
    {
        return $this->hasOne(\App\Models\Spes\Core\SpesInfo::class, 'personal_id', 'personal_id');
    }
}

