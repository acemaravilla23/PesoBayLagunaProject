<?php

namespace App\Models\Spes\Contact;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Address extends Model
{
    use HasFactory;

    protected $table = 'address_tbl';
    protected $primaryKey = 'address_id';

    public $timestamps = false;

    protected $fillable = [
        'spes_info_id',
        'address_type',
        'house_no',
        'barangay',
        'municipality',
        'province',
        'postal_code',
        'region',
        'country',
    ];

    public function spesInfo()
    {
        return $this->belongsTo(\App\Models\Spes\Core\SpesInfo::class, 'spes_info_id', 'spes_info_id');
    }
}

