<?php

namespace App\Models\Spes\Education;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TechvocInfo extends Model
{
    use HasFactory;

    protected $table = 'techvoc_info_tbl';
    protected $primaryKey = 'techvoc_id';

    public $timestamps = false;

    protected $fillable = [
        'school',
        'degree',
        'year_lvl',
        'date_attended',
    ];

    public function educationInfo()
    {
        return $this->hasOne(EducationInfo::class, 'techvoc_id', 'techvoc_id');
    }
}

