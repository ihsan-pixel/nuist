<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BpppmnuEventSession extends Model
{
    protected $fillable = ['event_id', 'title', 'start_at', 'end_at', 'attendance_open_at', 'attendance_close_at', 'sort_order'];

    protected $casts = ['start_at' => 'datetime', 'end_at' => 'datetime', 'attendance_open_at' => 'datetime', 'attendance_close_at' => 'datetime'];

    public function event()
    {
        return $this->belongsTo(BpppmnuEvent::class, 'event_id');
    }

    public function attendances()
    {
        return $this->hasMany(BpppmnuEventAttendance::class, 'session_id');
    }

    public function guestAttendances()
    {
        return $this->hasMany(BpppmnuEventGuestAttendance::class, 'session_id');
    }

    public function isOpen(): bool
    {
        return now()->betweenIncluded($this->attendance_open_at, $this->attendance_close_at);
    }
}
