<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartEventSessionAttendance extends Model
{
    protected $table = 'smart_event_session_attendances';

    protected $fillable = ['event_id', 'session_id', 'participant_id', 'registration_id', 'attended_at', 'recorded_by', 'device_identifier'];

    protected $casts = ['attended_at' => 'datetime'];

    public function session()
    {
        return $this->belongsTo(SmartEventSession::class, 'session_id');
    }
}
