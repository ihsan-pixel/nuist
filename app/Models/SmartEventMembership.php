<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartEventMembership extends Model
{
    protected $table = 'smart_event_memberships';
    protected $fillable = ['event_id', 'user_id', 'role', 'permissions', 'is_active'];
    protected $casts = ['permissions' => 'array', 'is_active' => 'boolean'];
    public function event() { return $this->belongsTo(SmartEvent::class, 'event_id'); }
    public function user() { return $this->belongsTo(User::class); }
}
