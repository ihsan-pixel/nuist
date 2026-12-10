<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SmartEventVipNotification extends Model { protected $table='smart_event_vip_notifications'; protected $fillable=['event_id','participant_id','registration_id','read_at','acknowledged_by']; protected $casts=['read_at'=>'datetime']; public function participant(){return $this->belongsTo(SmartEventParticipant::class,'participant_id');} }
