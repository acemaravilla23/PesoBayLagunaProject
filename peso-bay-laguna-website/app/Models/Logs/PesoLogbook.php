<?php

namespace App\Models\Logs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;

class PesoLogbook extends Model
{
    use HasFactory;

    protected $table = 'peso_logbook_tbl';
    protected $primaryKey = 'logbook_id';

    protected $fillable = [
        'log_date',
        'log_time',
        'visitor_type',
        'visitor_name',
        'contact_number',
        'address',
        'organization',
        'purpose',
        'purpose_details',
        'time_in',
        'time_out',
        'attended_by',
        'action_taken',
        'remarks',
        'status',
    ];

    protected $casts = [
        'log_date' => 'date',
    ];

    public function attendedByUser()
    {
        return $this->belongsTo(User::class, 'attended_by', 'user_id');
    }
}

