<?php

namespace App\Models\Spes\Contact;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Email extends Model
{
    use HasFactory;

    protected $table = 'email_tbl';
    protected $primaryKey = 'email_id';

    public $timestamps = false;

    protected $fillable = [
        'spes_info_id',
        'email',
        'email_verified_at',
        'status',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function spesInfo()
    {
        return $this->belongsTo(\App\Models\Spes\Core\SpesInfo::class, 'spes_info_id', 'spes_info_id');
    }
}

