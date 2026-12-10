<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartEventRegistration extends Model
{
    protected $table = 'smart_event_registrations';
    protected $fillable = ['event_id', 'participant_id', 'card_id', 'registered_at', 'distributed_at', 'registered_by', 'device_identifier', 'method', 'status', 'idempotency_key', 'metadata'];
    protected $casts = ['registered_at' => 'datetime', 'distributed_at' => 'datetime', 'metadata' => 'array'];
    public function event() { return $this->belongsTo(SmartEvent::class, 'event_id'); }
    public function participant() { return $this->belongsTo(SmartEventParticipant::class, 'participant_id'); }
    public function card() { return $this->belongsTo(SmartEventCard::class, 'card_id'); }
    public function operator() { return $this->belongsTo(User::class, 'registered_by'); }
}
