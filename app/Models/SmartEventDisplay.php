<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SmartEventDisplay extends Model { protected $table='smart_event_displays'; protected $fillable=['event_id','name','location','display_identifier','access_token_hash','mode','is_active','is_audio_leader','last_seen_at','settings']; protected $casts=['is_active'=>'boolean','is_audio_leader'=>'boolean','last_seen_at'=>'datetime','settings'=>'array']; }
