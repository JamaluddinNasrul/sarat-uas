<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'shift_id',
        'check_in',
        'check_out',
        'check_in_location',
        'check_out_location',
        'check_in_photo',
        'check_out_photo',
        'status',
        'notes',
        'work_duration',
        'overtime_duration',
        'late_duration',
    ];

    protected $casts = [
        'check_in' => 'datetime',
        'check_out' => 'datetime',
        'work_duration' => 'integer',
        'overtime_duration' => 'integer',
        'late_duration' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    // Calculate work duration in minutes
    public function calculateWorkDuration()
    {
        if ($this->check_in && $this->check_out) {
            return $this->check_in->diffInMinutes($this->check_out);
        }
        return 0;
    }

    // Calculate late duration
    public function calculateLateDuration()
    {
        if ($this->shift && $this->check_in) {
            $shiftStart = Carbon::parse($this->shift->start_time);
            $checkIn = Carbon::parse($this->check_in->format('H:i:s'));
            
            if ($checkIn->greaterThan($shiftStart)) {
                return $checkIn->diffInMinutes($shiftStart);
            }
        }
        return 0;
    }

    // Calculate overtime duration
    public function calculateOvertimeDuration()
    {
        if ($this->shift && $this->check_out) {
            $shiftEnd = Carbon::parse($this->shift->end_time);
            $checkOut = Carbon::parse($this->check_out->format('H:i:s'));
            
            if ($checkOut->greaterThan($shiftEnd)) {
                return $checkOut->diffInMinutes($shiftEnd);
            }
        }
        return 0;
    }

    // Get attendance status
    public function getStatusAttribute($value)
    {
        if (!$value && $this->check_in && !$this->check_out) {
            return 'on-duty';
        }
        return $value;
    }
}
