<?php

namespace App\Models\Spes\Contact;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Contact extends Model
{
    use HasFactory;

    protected $table = 'contact_tbl';
    protected $primaryKey = 'contact_id';

    public $timestamps = false;

    protected $fillable = [
        'spes_info_id',
        'phone',
        'status',
    ];

    public function spesInfo()
    {
        return $this->belongsTo(\App\Models\Spes\Core\SpesInfo::class, 'spes_info_id', 'spes_info_id');
    }
}

