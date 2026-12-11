<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SmartEventWelcomeJob extends Model { protected $table='smart_event_welcome_jobs'; protected $fillable=['event_id','registration_id','session_id','participant_id','status','priority','voice_status','voice_engine','claimed_at','completed_at','attempts','failure_reason','idempotency_key','claimed_by_display','claim_token_hash']; protected $casts=['claimed_at'=>'datetime','completed_at'=>'datetime']; protected $hidden=['claim_token_hash']; public function participant(){return $this->belongsTo(SmartEventParticipant::class,'participant_id');} public function event(){return $this->belongsTo(SmartEvent::class,'event_id');} }
