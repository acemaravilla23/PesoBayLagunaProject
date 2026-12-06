<?php

namespace App\Models\Spes\Contact;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Skill extends Model
{
    use HasFactory;

    protected $table = 'skills_tbl';
    protected $primaryKey = 'skill_id';

    public $timestamps = false;

    protected $fillable = [
        'spes_info_id',
        'skill',
    ];

    public function spesInfo()
    {
        return $this->belongsTo(\App\Models\Spes\Core\SpesInfo::class, 'spes_info_id', 'spes_info_id');
    }
}

