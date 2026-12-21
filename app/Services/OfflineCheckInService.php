<?php
namespace App\Services;
use App\Models\{CheckinDevice,Event,OfflineCheckin,Registration,Ticket};
use Illuminate\Support\Facades\DB; use Illuminate\Support\Str;
class OfflineCheckInService{
 public function registerDevice(Event $event,?int $userId,string $name):array{
  $key='dev_'.Str::random(48);
  $d=CheckinDevice::create(['event_id'=>$event->id,'user_id'=>$userId,'name'=>$name,'device_key_hash'=>hash('sha256',$key),'last_seen_at'=>now()]);
  return ['device'=>$d,'key'=>$key]; // key shown once
 }
 public function device(Event $event,?string $key):?CheckinDevice{
  if(!$key) return null;
  return CheckinDevice::where('event_id',$event->id)->where('device_key_hash',hash('sha256',$key))->first();
 }
 /** Manifest contains only hashes + display data, never raw tokens/emails. */
 public function manifest(Event $event):array{
  return ['event_id'=>$event->id,'title'=>$event->title,'generated_at'=>now()->toIso8601String(),
   'tickets'=>$event->tickets()->with('registration:id,status')->get()->map(fn(Ticket $t)=>[
    'hash'=>hash('sha256',(string)$t->token),'number_hash'=>hash('sha256',Str::upper($t->ticket_number)),
    'ticket_number'=>$t->displayNumber(),'attendee'=>$t->attendeeName(),'status'=>$t->status,
    'registration_status'=>$t->registration?->status])->values()->all()];
 }
 /** Idempotent multi-device sync: client_uuid unique; first valid scan wins. */
 public function sync(Event $event,CheckinDevice $device,array $scans):array{
  $device->update(['last_seen_at'=>now()]); $out=[];
  foreach($scans as $s){
   $uuid=(string)($s['client_uuid']??Str::uuid());
   $existing=OfflineCheckin::where('client_uuid',$uuid)->first();
   if($existing){$out[]=['client_uuid'=>$uuid,'result'=>$existing->result,'duplicate_sync'=>true];continue;}
   $lookup=trim((string)($s['lookup']??'')); $hash=hash('sha256',$lookup);
   $ticket=Ticket::where('event_id',$event->id)->get()->first(fn(Ticket $t)=>hash_equals(hash('sha256',(string)$t->token),$hash)||hash_equals(hash('sha256',Str::upper($t->ticket_number)),hash('sha256',Str::upper($lookup))));
   $result='invalid';
   if($ticket){
     $result=DB::transaction(function()use($ticket){
       $locked=Ticket::lockForUpdate()->find($ticket->id);
       if($locked->isCancelled()) return 'ticket_cancelled';
       if($locked->registration?->isCancelled()) return 'registration_cancelled';
       if($locked->registration?->isPending()) return 'payment_pending';
       if($locked->isCheckedIn()) return 'already_checked_in';
       $locked->update(['status'=>Event::TICKET_STATUS_CHECKED_IN,'checked_in_at'=>now()]);
       $reg=$locked->registration;
       if($reg&&!$reg->tickets()->where('status',Event::TICKET_STATUS_VALID)->exists()) $reg->update(['status'=>Registration::STATUS_ATTENDED]);
       return 'checked_in';
     });
   }
   OfflineCheckin::create(['client_uuid'=>$uuid,'event_id'=>$event->id,'ticket_id'=>$ticket?->id,'checkin_device_id'=>$device->id,'lookup_hash'=>$hash,'result'=>$result,'checked_in_at_client'=>$s['checked_in_at']??null,'synced_at'=>now()]);
   $out[]=['client_uuid'=>$uuid,'result'=>$result,'ticket_number'=>$ticket?->displayNumber()];
  }
  return $out;
 }
}
