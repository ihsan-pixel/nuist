<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartEventParticipant extends Model
{
    protected $table = 'smart_event_participants';
    protected $fillable = ['event_id', 'participant_number', 'full_name', 'greeting_name', 'name_audio_path', 'organization', 'position', 'category_id', 'group_name', 'is_vip', 'is_active', 'public_welcome_opt_out', 'status', 'user_id'];
    protected $casts = ['is_vip' => 'boolean', 'is_active' => 'boolean', 'public_welcome_opt_out' => 'boolean'];
    /** Nama yang ditampilkan dan dibacakan. */
    public function getCalledNameAttribute(): string
    {
        return (string) ($this->greeting_name ?: $this->full_name);
    }

    // Alamat relatif, agar bisa diambil dari domain mana pun aplikasi dibuka.
    public function getNameAudioUrlAttribute(): ?string
    {
        return $this->name_audio_path ? '/storage/'.$this->name_audio_path : null;
    }

    public function event() { return $this->belongsTo(SmartEvent::class, 'event_id'); }
    public function category() { return $this->belongsTo(SmartEventCategory::class, 'category_id'); }
    public function card() { return $this->hasOne(SmartEventCard::class, 'participant_id'); }
    public function user() { return $this->belongsTo(User::class); }
    public function registration() { return $this->hasOne(SmartEventRegistration::class, 'participant_id'); }
}
