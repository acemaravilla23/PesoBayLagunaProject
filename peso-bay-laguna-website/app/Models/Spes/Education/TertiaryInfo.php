<?php

namespace App\Models\Spes\Education;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TertiaryInfo extends Model
{
    use HasFactory;

    protected $table = 'tertiary_info_tbl';
    protected $primaryKey = 'tertiary_id';

    public $timestamps = false;

    protected $fillable = [
        'school',
        'degree',
        'year_lvl',
        'date_attended',

    ];

    public function educationInfo()
    {
        return $this->hasOne(EducationInfo::class, 'tertiary_id', 'tertiary_id');
    }
}

