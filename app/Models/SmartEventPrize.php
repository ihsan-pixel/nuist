<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartEventPrize extends Model
{
    protected $table = 'smart_event_prizes';
    protected $fillable = ['event_id', 'name', 'quantity'];
    protected $casts = ['quantity' => 'integer'];
    public function draws() { return $this->hasMany(SmartEventDraw::class, 'prize_id'); }
}
