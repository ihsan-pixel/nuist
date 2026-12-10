<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartEventCard extends Model
{
    protected $table = 'smart_event_cards';
    protected $fillable = ['event_id', 'participant_id', 'card_number', 'token_hash', 'raw_token', 'status', 'printed_at', 'distributed_at', 'revoked_at', 'replaced_by_id'];
    protected $casts = ['printed_at' => 'datetime', 'distributed_at' => 'datetime', 'revoked_at' => 'datetime', 'raw_token' => 'encrypted'];
    protected $hidden = ['token_hash', 'raw_token'];
    public function event() { return $this->belongsTo(SmartEvent::class, 'event_id'); }
    public function participant() { return $this->belongsTo(SmartEventParticipant::class, 'participant_id'); }
    public function registrations() { return $this->hasMany(SmartEventRegistration::class, 'card_id'); }
}
