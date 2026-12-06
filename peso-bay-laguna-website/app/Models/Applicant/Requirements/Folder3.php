<?php

namespace App\Models\Applicant\Requirements;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Folder3 extends Model
{
    use HasFactory;

    protected $table = 'folder3_tbl';
    protected $primaryKey = 'folder3_id';

    protected $fillable = [
        'birth_cert',
        'brgy_indigency',
    ];

    public function spesRequirement()
    {
        return $this->hasOne(SpesRequirement::class, 'folder3_id', 'folder3_id');
    }
}

