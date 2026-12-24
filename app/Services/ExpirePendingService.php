<?php
namespace App\Services;
use App\Models\{Event,Payment,Registration};
use Illuminate\Support\Facades\DB;
class ExpirePendingService{
 public function expireEvent(Event $event):int{ return $this->expire(Registration::where('event_id',$event->id)); }
 public function expireAll():int{ return $this->expire(Registration::query()); }
 private function expire($query):int{
  $stale=$query->where('status',Registration::STATUS_PENDING)->where('registered_at','<',now()->subMinutes(30))->pluck('id'); $n=0;
  foreach($stale as $id){ DB::transaction(function()use($id,&$n){
   $r=Registration::whereKey($id)->lockForUpdate()->first();
   if(!$r||$r->status!==Registration::STATUS_PENDING||$r->registered_at>=now()->subMinutes(30)) return;
   if($r->payments()->where('status',Payment::STATUS_SUCCESSFUL)->exists()) return; // paid: settle path owns it
   $r->payments()->where('status',Payment::STATUS_PENDING)->update(['status'=>Payment::STATUS_ABANDONED]);
   app(PricingService::class)->release($r); app(SeatService::class)->release($r,true);
   $r->update(['status'=>Registration::STATUS_CANCELLED]); $n++;
  }); }
  return $n;
 }
}
