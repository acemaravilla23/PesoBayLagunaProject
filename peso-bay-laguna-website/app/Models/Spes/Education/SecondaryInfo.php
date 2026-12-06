<?php

namespace App\Models\Spes\Education;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SecondaryInfo extends Model
{
    use HasFactory;

    protected $table = 'secondary_info_tbl';
    protected $primaryKey = 'secondary_id';

    public $timestamps = false;

    protected $fillable = [
        'school',
        'degree',
        'year_lvl',
        'date_attended',
    ];

    public function educationInfo()
    {
        return $this->hasOne(EducationInfo::class, 'secondary_id', 'secondary_id');
    }
}

