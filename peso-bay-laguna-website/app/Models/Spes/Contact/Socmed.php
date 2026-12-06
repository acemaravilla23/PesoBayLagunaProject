<?php

namespace App\Models\Spes\Contact;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Socmed extends Model
{
    use HasFactory;

    protected $table = 'socmed_tbl';
    protected $primaryKey = 'socmed_id';

    public $timestamps = false;

    protected $fillable = [
        'spes_info_id',
        'socmed',
        'socmed_name',
        'status',
    ];

    public function spesInfo()
    {
        return $this->belongsTo(\App\Models\Spes\Core\SpesInfo::class, 'spes_info_id', 'spes_info_id');
    }
}

