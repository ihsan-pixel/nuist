<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartEventActivity extends Model
{
    protected $table = 'smart_event_activity_logs';
    protected $fillable = ['event_id', 'user_id', 'action', 'subject_type', 'subject_id', 'reason', 'metadata'];
    protected $casts = ['metadata' => 'array'];
    public function event() { return $this->belongsTo(SmartEvent::class, 'event_id'); }
    public function user() { return $this->belongsTo(User::class); }
}
