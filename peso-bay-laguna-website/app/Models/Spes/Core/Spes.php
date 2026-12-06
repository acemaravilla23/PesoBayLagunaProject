<?php

namespace App\Models\Spes\Core;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;
use App\Models\General\SpesDocument;

class Spes extends Model
{
    use HasFactory;

    protected $table = 'spes_tbl';
    protected $primaryKey = 'spes_id';

    protected $fillable = [
        'user_id',
        'spes_info_id',
        'spes_batch_id',
        'spes_id_no',
        'classification',
        'district',
        'status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function spesInfo()
    {
        return $this->belongsTo(SpesInfo::class, 'spes_info_id', 'spes_info_id');
    }

    public function spesBatch()
    {
        return $this->belongsTo(SpesBatch::class, 'spes_batch_id', 'spes_batch_id');
    }

    public function spesAvailment()
    {
        return $this->hasOne(SpesAvailment::class, 'spes_id', 'spes_id');
    }

    public function deployments()
    {
        return $this->hasMany(\App\Models\Spes\Deployment\Deployment::class, 'spes_id', 'spes_id');
    }

    public function dtrRecords()
    {
        return $this->hasMany(\App\Models\Spes\Deployment\SpesDtr::class, 'spes_id', 'spes_id');
    }

    public function payrollRecords()
    {
        return $this->hasMany(\App\Models\Spes\Deployment\Payroll::class, 'spes_id', 'spes_id');
    }

    public function documents()
    {
        return $this->hasMany(SpesDocument::class, 'spes_id', 'spes_id');
    }

}

