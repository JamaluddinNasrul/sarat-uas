<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'start_time',
        'end_time',
        'tolerance_late',
        'tolerance_early',
        'is_active',
    ];

    protected $casts = [
        'tolerance_late' => 'integer',
        'tolerance_early' => 'integer',
        'is_active' => 'boolean',
    ];

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function userShifts()
    {
        return $this->hasMany(UserShift::class);
    }

    // Get shift duration in hours
    public function getShiftDuration()
    {
        $start = \Carbon\Carbon::parse($this->start_time);
        $end = \Carbon\Carbon::parse($this->end_time);
        return $start->diffInHours($end);
    }
}
