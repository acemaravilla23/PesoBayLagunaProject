<?php

namespace App\Models\Applicant\Renewal;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RenewalFolder4 extends Model
{
    use HasFactory;

    protected $table = 'renewal_folder4_tbl';
    protected $primaryKey = 'renewal_folder4_id';

    protected $fillable = [
        'endorsement_renewal',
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

    public function renewalRequirement()
    {
        return $this->hasOne(RenewalRequirement::class, 'folder4_id', 'folder4_id');
    }
}

