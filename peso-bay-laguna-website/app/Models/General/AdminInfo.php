<?php

namespace App\Models\General;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;

class AdminInfo extends Model
{
    use HasFactory;

    protected $table = 'admin_personalinfo_tbl';
    protected $primaryKey = 'admin_info_id';

    protected $fillable = [
        'user_id',
        'profile_picture',
        'phone',
        'bio',
        'department',
        'position',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}

