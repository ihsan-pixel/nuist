<?php
namespace App\Services;
use App\Models\{SmartEvent,SmartEventRegistration,SmartEventWelcomeJob,SmartEventVipNotification};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class SmartEventRegistrationService {
 public function register(Request $request, SmartEvent $event, array $data): SmartEventRegistration {
  $created=false; $registration=DB::transaction(function() use($request,$event,$data,&$created){$locked=SmartEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();abort_if($locked->status==='archived',422,'Event ini sudah diarsipkan.');$card=$locked->cards()->where('token_hash',hash('sha256',$data['token']))->lockForUpdate()->first();abort_unless($card&&$card->status!=='revoked',422,'QR kartu tidak valid atau sudah dicabut.');$participant=$card->participant()->lockForUpdate()->first();abort_unless($participant?->is_active,422,'Peserta tidak aktif.');$existing=$locked->registrations()->where('participant_id',$participant->id)->first();if($existing)return $existing;$distributed=$request->boolean('distributed');$created=true;$r=$locked->registrations()->create(['participant_id'=>$participant->id,'card_id'=>$card->id,'registered_at'=>now(),'distributed_at'=>$distributed?now():null,'registered_by'=>$request->user()->id,'device_identifier'=>$data['device_identifier']??null,'method'=>'qr','status'=>$distributed?'distributed':'registered','idempotency_key'=>$data['idempotency_key'],'metadata'=>['client_ip_hash'=>hash_hmac('sha256',(string)$request->ip(),(string)config('app.key'))]]);if($distributed)$card->update(['status'=>'distributed','distributed_at'=>now()]);return $r;}, 5);
  if($created){$registration->load('participant');DB::afterCommit(function()use($event,$registration){if(!$registration->participant->public_welcome_opt_out) SmartEventWelcomeJob::firstOrCreate(['registration_id'=>$registration->id],['event_id'=>$event->id,'participant_id'=>$registration->participant_id,'status'=>'pending','priority'=>$registration->participant->is_vip?100:0,'idempotency_key'=>'welcome-'.$registration->id]);if($registration->participant->is_vip)SmartEventVipNotification::firstOrCreate(['event_id'=>$event->id,'registration_id'=>$registration->id],['participant_id'=>$registration->participant_id]);});}
  return $registration;
 }
}
