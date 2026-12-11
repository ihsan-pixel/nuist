<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartEventSession extends Model
{
    protected $table = 'smart_event_sessions';

    protected $fillable = ['event_id', 'name', 'opens_at', 'closes_at'];

    protected $casts = ['opens_at' => 'datetime', 'closes_at' => 'datetime'];

    public function attendances()
    {
        return $this->hasMany(SmartEventSessionAttendance::class, 'session_id');
    }
}
