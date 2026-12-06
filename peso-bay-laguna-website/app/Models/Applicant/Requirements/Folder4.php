<?php

namespace App\Models\Applicant\Requirements;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Folder4 extends Model
{
    use HasFactory;

    protected $table = 'folder4_tbl';
    protected $primaryKey = 'folder4_id';

    protected $fillable = [
        'application_form',
        'coe',
        'school_cert',
        '1st_sem_regform',
        '2nd_sem_regform',
        'brgy_indigency',
        '1st_sem_cog',
        '1st_quarter_cog',
        '1st_quarter_coe',
        'birth_cert',
    ];

    public function spesRequirement()
    {
        return $this->hasOne(SpesRequirement::class, 'folder4_id', 'folder4_id');
    }
}

