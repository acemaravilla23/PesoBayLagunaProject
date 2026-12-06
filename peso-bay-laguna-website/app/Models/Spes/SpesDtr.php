<?php

namespace App\Models\Spes;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Spes\Core\Spes;
use App\Models\Spes\Deployment\Deployment;



class SpesDtr extends Model
{
    use HasFactory;

    protected $table = 'spes_dtr_tbl';
    protected $primaryKey = 'dtr_id';

    protected $fillable = [
        'spes_id',
        'deployment_id',
        'day',
        'date_worked',
        'time_in_am',
        'time_out_am',
        'time_in_pm',
        'time_out_pm',
        'hours_worked',
        'late_minutes',
        'undertime_hours',
        'undertime_minutes',
        'status',
        'remarks',
    ];

    protected $casts = [
        'date_worked' => 'date',
        'time_in_am' => 'datetime:H:i',
        'time_out_am' => 'datetime:H:i',
        'time_in_pm' => 'datetime:H:i',
        'time_out_pm' => 'datetime:H:i',
        'hours_worked' => 'decimal:2',
        'late_minutes' => 'integer',
        'undertime_hours' => 'decimal:2',
        'undertime_minutes' => 'integer',
    ];

    // Relationships
    public function spes()
    {
        return $this->belongsTo(Spes::class, 'spes_id', 'spes_id');
    }

    public function deployment()
    {
        return $this->belongsTo(Deployment::class, 'deployment_id', 'deployment_id');
    }

    // Scopes
    public function scopePresent($query)
    {
        return $query->where('status', 'Present');
    }

    public function scopeAbsent($query)
    {
        return $query->where('status', 'Absent');
    }

    public function scopeLate($query)
    {
        return $query->where('status', 'Late');
    }

    public function scopeForMonth($query, $year, $month)
    {
        return $query->whereYear('date_worked', $year)
                    ->whereMonth('date_worked', $month);
    }

    public function scopeForDate($query, $date)
    {
        return $query->whereDate('date_worked', $date);
    }

    // Accessors
    public function getFormattedTimeInAmAttribute()
    {
        return $this->time_in_am ? $this->time_in_am->format('H:i') : null;
    }

    public function getFormattedTimeOutAmAttribute()
    {
        return $this->time_out_am ? $this->time_out_am->format('H:i') : null;
    }

    public function getFormattedTimeInPmAttribute()
    {
        return $this->time_in_pm ? $this->time_in_pm->format('H:i') : null;
    }

    public function getFormattedTimeOutPmAttribute()
    {
        return $this->time_out_pm ? $this->time_out_pm->format('H:i') : null;
    }

    public function getTotalUndertimeAttribute()
    {
        return $this->undertime_hours + ($this->undertime_minutes / 60);
    }

    public function getIsWeekendAttribute()
    {
        return $this->date_worked->isWeekend();
    }

    public function getIsHolidayAttribute()
    {
        return $this->status === 'Holiday';
    }

    // Methods
    public function calculateTotalHours()
    {
        $totalHours = 0;

        if ($this->time_in_am && $this->time_out_am) {
            $amHours = $this->time_out_am->diffInMinutes($this->time_in_am) / 60;
            $totalHours += $amHours;
        }

        if ($this->time_in_pm && $this->time_out_pm) {
            $pmHours = $this->time_out_pm->diffInMinutes($this->time_in_pm) / 60;
            $totalHours += $pmHours;
        }

        return round($totalHours, 2);
    }

    public function calculateLateMinutes()
    {
        if (!$this->time_in_am) {
            return 0;
        }

        $officialStart = $this->time_in_am->copy()->setTime(8, 0); // 8:00 AM
        $lateMinutes = $this->time_in_am->diffInMinutes($officialStart);

        return $this->time_in_am > $officialStart ? $lateMinutes : 0;
    }

    public function calculateUndertime()
    {
        $totalHours = $this->calculateTotalHours();
        $officialHours = 8; // Standard 8-hour work day

        if ($totalHours >= $officialHours) {
            return ['hours' => 0, 'minutes' => 0];
        }

        $undertime = $officialHours - $totalHours;
        $undertimeHours = floor($undertime);
        $undertimeMinutes = round(($undertime - $undertimeHours) * 60);

        return [
            'hours' => $undertimeHours,
            'minutes' => $undertimeMinutes
        ];
    }
}
