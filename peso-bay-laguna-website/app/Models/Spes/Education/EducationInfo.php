<?php

namespace App\Models\Spes\Education;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class EducationInfo extends Model
{
    use HasFactory;

    protected $table = 'education_info_tbl';
    protected $primaryKey = 'education_id';

    public $timestamps = false;

    protected $fillable = [
        'elementary_id',
        'secondary_id',
        'tertiary_id',
        'techvoc_id',
    ];

    public function elementary()
    {
        return $this->belongsTo(ElementaryInfo::class, 'elementary_id', 'elementary_id');
    }

    public function secondary()
    {
        return $this->belongsTo(SecondaryInfo::class, 'secondary_id', 'secondary_id');
    }

    public function tertiary()
    {
        return $this->belongsTo(TertiaryInfo::class, 'tertiary_id', 'tertiary_id');
    }

    public function techvoc()
    {
        return $this->belongsTo(TechvocInfo::class, 'techvoc_id', 'techvoc_id');
    }

    public function spesInfo()
    {
        return $this->hasOne(\App\Models\Spes\Core\SpesInfo::class, 'education_id', 'education_id');
    }
}

