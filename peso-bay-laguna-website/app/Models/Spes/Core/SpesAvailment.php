<?php

namespace App\Models\Spes\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SpesAvailment extends Model
{
    use HasFactory;

    protected $table = 'spes_availment_tbl';
    protected $primaryKey = 'availment_id';

    protected $fillable = [
        'spes_id',
        'classification',
        '1st_availment_id',
        '1st_availment_status',
        '2nd_availment_id',
        '2nd_availment_status',
        '3rd_availment_id',
        '3rd_availment_status',
        '4th_availment_id',
        '4th_availment_status',
        'status',
    ];

    public function spes()
    {
        return $this->belongsTo(Spes::class, 'spes_id', 'spes_id');
    }

    public function firstAvailment()
    {
        return $this->belongsTo(\App\Models\Spes\Availment\FirstAvailment::class, '1st_availment_id', '1st_availment_id');
    }

    public function secondAvailment()
    {
        return $this->belongsTo(\App\Models\Spes\Availment\SecondAvailment::class, '2nd_availment_id', '2nd_availment_id');
    }

    public function thirdAvailment()
    {
        return $this->belongsTo(\App\Models\Spes\Availment\ThirdAvailment::class, '3rd_availment_id', '3rd_availment_id');
    }

    public function fourthAvailment()
    {
        return $this->belongsTo(\App\Models\Spes\Availment\FourthAvailment::class, '4th_availment_id', '4th_availment_id');
    }

    public function deployments()
    {
        return $this->hasMany(\App\Models\Spes\Deployment\Deployment::class, 'availment_id', 'availment_id');
    }
}

