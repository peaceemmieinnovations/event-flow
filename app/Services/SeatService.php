<?php
namespace App\Services;
use App\Models\{Event,Registration,TableSeat,Ticket};
use Illuminate\Support\Facades\DB;use Illuminate\Support\Str;
class SeatService{
 public function map(Event $event):array{
  $this->releaseExpired($event);
  return $event->tables()->with('seats')->get()->map(fn($t)=>['id'=>$t->id,'name'=>$t->name,'capacity'=>$t->capacity,'price_amount'=>$t->price_amount,'x'=>$t->pos_x,'y'=>$t->pos_y,'shape'=>$t->shape,
   'seats'=>$t->seats->map(fn(TableSeat $s)=>['id'=>$s->id,'label'=>$s->label,'status'=>$s->effectiveStatus()])->values()])->values()->all();
 }
 public function hold(Event $event,array $seatIds):string{
  $token=Str::random(32);
  DB::transaction(function()use($event,$seatIds,$token){
   $seats=TableSeat::where('event_id',$event->id)->whereIn('id',$seatIds)->lockForUpdate()->get();
   if($seats->count()!==count(array_unique($seatIds))) throw new \DomainException('Some seats do not exist.');
   foreach($seats as $s){ if($s->effectiveStatus()!=='available') throw new \DomainException('Seat '.$s->label.' is no longer available.'); }
   TableSeat::whereIn('id',$seatIds)->update(['status'=>'reserved','hold_token'=>$token,'held_until'=>now()->addMinutes(10)]);
  }); return $token;
 }
 /** Assign seats to a registration: reserved while pending/approval, sold when confirmed. */
 public function assign(Registration $r,array $seatIds,?string $holdToken=null):void{
  if(!$seatIds) return;
  DB::transaction(function()use($r,$seatIds,$holdToken){
   $seats=TableSeat::where('event_id',$r->event_id)->whereIn('id',$seatIds)->lockForUpdate()->get();
   if($seats->count()!==count($seatIds)) throw new \DomainException('Some seats do not exist.');
   foreach($seats as $s){ $ok=$s->effectiveStatus()==='available'||($holdToken&&$s->hold_token===$holdToken); if(!$ok) throw new \DomainException('Seat '.$s->label.' is taken.'); }
   $status=$r->isConfirmed()?'sold':'reserved';
   foreach($seats as $s) $s->update(['status'=>$status,'registration_id'=>$r->id,'hold_token'=>null,'held_until'=>$status==='reserved'?now()->addMinutes(30):null]);
   $r->update(['seat_ids'=>array_values($seatIds)]);
  });
 }
 /** Link each attendee ticket to its seat (group table: every guest own QR + seat). */
 public function linkTickets(Registration $r):void{
  $seatIds=$r->seat_ids??[]; if(!$seatIds) return;
  $tickets=$r->tickets()->orderBy('id')->get(); $seats=TableSeat::whereIn('id',$seatIds)->get()->keyBy('id');
  foreach($tickets as $i=>$ticket){ $seat=$seats[$seatIds[$i]??0]??null; if(!$seat) continue;
   $ticket->update(['table_seat_id'=>$seat->id,'seat_label'=>$seat->label]);
   $seat->update(['ticket_id'=>$ticket->id,'status'=>$r->isConfirmed()||$r->isAttended()?'sold':'reserved']); }
 }
 public function releaseExpired(Event $event):void{
  TableSeat::where('event_id',$event->id)->where('status','reserved')->whereNull('registration_id')
   ->where('held_until','<',now())->update(['status'=>'available','hold_token'=>null,'held_until'=>null]);
  app(ExpirePendingService::class)->expireEvent($event);
 }
 public function release(Registration $r,bool $includeSold=false):void{
  TableSeat::where('registration_id',$r->id)->when(!$includeSold,fn($q)=>$q->where('status','!=','sold'))
   ->update(['status'=>'available','registration_id'=>null,'ticket_id'=>null,'hold_token'=>null,'held_until'=>null]);
 }
}
