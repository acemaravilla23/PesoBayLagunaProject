<?php

namespace App\Models\Applicant\Requirements;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Folder1 extends Model
{
    use HasFactory;

    protected $table = 'folder1_tbl';
    protected $primaryKey = 'folder1_id';

    protected $fillable = [
        'application_form',
        'employment_cert',
        'school_cert',
    ];

    public function spesRequirement()
    {
        return $this->hasOne(SpesRequirement::class, 'folder1_id', 'folder1_id');
    }
}

