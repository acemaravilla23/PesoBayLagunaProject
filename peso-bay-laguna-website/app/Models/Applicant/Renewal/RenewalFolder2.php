<?php

namespace App\Models\Applicant\Renewal;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RenewalFolder2 extends Model
{
    use HasFactory;

    protected $table = 'renewal_folder2_tbl';
    protected $primaryKey = 'renewal_folder2_id';

    protected $fillable = [
        '1st_sem_regform',
        '2nd_sem_regform',
        '1st_sem_cog',
        '1st_quarter_cog',
        '1st_quarter_coe',
    ];

    public function renewalRequirement()
    {
        return $this->hasOne(RenewalRequirement::class, 'folder2_id', 'folder2_id');
    }
}

