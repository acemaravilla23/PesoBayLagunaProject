<?php

namespace App\Models\Spes\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;

class SpesInfo extends Model
{
    use HasFactory;

    protected $table = 'spes_info_tbl';
    protected $primaryKey = 'spes_info_id';

    protected $fillable = [
        'user_id',
        'personal_id',
        'beneficiary_id',
        'education_id',
        'student_type',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function personalInfo()
    {
        return $this->belongsTo(\App\Models\Spes\Personal\PersonalInfo::class, 'personal_id', 'personal_id');
    }

    public function beneficiaryInfo()
    {
        return $this->belongsTo(\App\Models\Spes\Personal\BeneficiaryInfo::class, 'beneficiary_id', 'beneficiary_id');
    }

    public function educationInfo()
    {
        return $this->belongsTo(\App\Models\Spes\Education\EducationInfo::class, 'education_id', 'education_id');
    }

    public function spes()
    {
        return $this->hasOne(Spes::class, 'spes_info_id', 'spes_info_id');
    }

    public function skills()
    {
        return $this->hasMany(\App\Models\Spes\Contact\Skill::class, 'spes_info_id', 'spes_info_id');
    }

    public function contacts()
    {
        return $this->hasMany(\App\Models\Spes\Contact\Contact::class, 'spes_info_id', 'spes_info_id');
    }

    public function emails()
    {
        return $this->hasMany(\App\Models\Spes\Contact\Email::class, 'spes_info_id', 'spes_info_id');
    }

    public function socmeds()
    {
        return $this->hasMany(\App\Models\Spes\Contact\Socmed::class, 'spes_info_id', 'spes_info_id');
    }

    public function addresses()
    {
        return $this->hasMany(\App\Models\Spes\Contact\Address::class, 'spes_info_id', 'spes_info_id');
    }

    public function applicant()
    {
        return $this->hasOne(\App\Models\Applicant\SpesNewApplicant::class, 'spes_info_id', 'spes_info_id');
    }

    public function orientation()
    {
        return $this->hasOne(\App\Models\Applicant\SpesOrientation::class, 'spes_info_id', 'spes_info_id');
    }
}

