<?php

namespace App\Models\Applicant\Renewal;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RenewalFolder3 extends Model
{
    use HasFactory;

    protected $table = 'renewal_folder3_tbl';
    protected $primaryKey = 'renewal_folder3_id';

    protected $fillable = [
        'birth_cert',
        'brgy_indigency',
    ];

    public function renewalRequirement()
    {
        return $this->hasOne(RenewalRequirement::class, 'folder3_id', 'folder3_id');
    }
}

