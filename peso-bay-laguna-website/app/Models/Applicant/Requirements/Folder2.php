<?php

namespace App\Models\Applicant\Requirements;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Folder2 extends Model
{
    use HasFactory;

    protected $table = 'folder2_tbl';
    protected $primaryKey = 'folder2_id';

    protected $fillable = [
        '1st_sem_regform',
        '2nd_sem_regform',
        '1st_sem_cog',
        '1st_quarter_cog',
        '1st_quarter_coe',
    ];

    public function spesRequirement()
    {
        return $this->hasOne(SpesRequirement::class, 'folder2_id', 'folder2_id');
    }
}

