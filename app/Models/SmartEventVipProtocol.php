<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SmartEventVipProtocol extends Model { protected $table='smart_event_vip_protocols'; protected $fillable=['event_id','participant_id','status','arrived_at','acknowledged_by','internal_notes']; protected $casts=['arrived_at'=>'datetime']; }
