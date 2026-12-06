<?php

namespace App\Models\Applicant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Spes\Core\SpesInfo;

class SpesOrientation extends Model
{
    use HasFactory;

    protected $table = 'spes_orientation_tbl';
    protected $primaryKey = 'orientation_id';

    protected $fillable = [
        'spes_info_id',
        'district',
        'orientation_schedule',
        'orientation_location',
        'orientation_building',
        'orientation_room',
        'results',
    ];

    protected $casts = [
        'orientation_schedule' => 'datetime',
    ];

    public function spesInfo()
    {
        return $this->belongsTo(SpesInfo::class, 'spes_info_id', 'spes_info_id');
    }
}

