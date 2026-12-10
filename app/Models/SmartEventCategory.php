<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartEventCategory extends Model
{
    protected $table = 'smart_event_categories';
    protected $fillable = ['event_id', 'name', 'sort_order', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];
    public function event() { return $this->belongsTo(SmartEvent::class, 'event_id'); }
    public function participants() { return $this->hasMany(SmartEventParticipant::class, 'category_id'); }
}
