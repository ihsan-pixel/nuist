<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartEventDraw extends Model
{
    protected $table = 'smart_event_draws';
    protected $fillable = ['event_id', 'prize_id', 'participant_id', 'drawn_by', 'is_absent'];
    protected $casts = ['is_absent' => 'boolean'];
    public function participant() { return $this->belongsTo(SmartEventParticipant::class, 'participant_id'); }
}
