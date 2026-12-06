<?php

namespace App\Models\Applicant\Renewal;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RenewalFolder1 extends Model
{
    use HasFactory;

    protected $table = 'renewal_folder1_tbl';
    protected $primaryKey = 'renewal_folder1_id';

    protected $fillable = [
        'application_form',
        'employment_cert',
        'school_cert',
    ];

    public function renewalRequirement()
    {
        return $this->hasOne(RenewalRequirement::class, 'folder1_id', 'folder1_id');
    }
}

