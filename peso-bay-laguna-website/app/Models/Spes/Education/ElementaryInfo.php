<?php

namespace App\Models\Spes\Education;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ElementaryInfo extends Model
{
    use HasFactory;

    protected $table = 'elementary_info_tbl';
    protected $primaryKey = 'elementary_id';

    public $timestamps = false;

    protected $fillable = [
        'school',
        'degree',
        'year_lvl',
        'date_attended',
    ];

    public function educationInfo()
    {
        return $this->hasOne(EducationInfo::class, 'elementary_id', 'elementary_id');
    }
}

