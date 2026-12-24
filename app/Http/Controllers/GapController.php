<?php
namespace App\Http\Controllers;
use App\Models\{Affiliate,CryptoCharge,Event,Integration,Payment,Payout,Registration,SavedEvent,ServiceRequest,Ticket};
use App\Services\{GrowthService,MoneyMovementService,OfflineCheckInService,WalletCalendarService};
use Illuminate\Http\Request; use Illuminate\Support\Facades\Hash; use Illuminate\Support\Str;
class GapController extends Controller{
 public function discover(Request $r,GrowthService $g){
  $events=$g->discovery($r->only(['q','city','category','currency','format','price','date','sort']))->paginate(24)->withQueryString();
  return view('discover.index',['events'=>$events,'filters'=>$r->all(),
   'cities'=>Event::published()->distinct()->pluck('city')->filter()->values()]);
 }
 public function saveEvent(Request $r,Event $event){ abort_unless($event->isPublished(),404);
  $s=SavedEvent::where('user_id',$r->user()->id)->where('event_id',$event->id)->first();
  $s?$s->delete():SavedEvent::create(['user_id'=>$r->user()->id,'event_id'=>$event->id]);
  return back()->with('status',$s?'Removed from saved.':'Saved.');
 }
 public function offlinePage(Request $r,Event $event){ $this->door($r,$event); return view('checkin.offline',['event'=>$event]); }
 public function registerDevice(Request $r,Event $event,OfflineCheckInService $s){
  $this->door($r,$event);
  $data=$r->validate(['name'=>['required','string','max:80']]);
  $out=$s->registerDevice($event,$r->user()->id,$data['name']);
  return response()->json(['device_id'=>$out['device']->id,'device_key'=>$out['key'],'note'=>'Store this key on the device; shown once.']);
 }
 public function manifest(Request $r,Event $event,OfflineCheckInService $s){
  if(!$s->device($event,$r->header('X-Device-Key'))){ $this->door($r,$event); }
  return response()->json($s->manifest($event));
 }
 public function sync(Request $r,Event $event,OfflineCheckInService $s){
  $device=$s->device($event,$r->header('X-Device-Key')); abort_unless($device,403);
  $data=$r->validate(['scans'=>['required','array','max:500'],'scans.*.client_uuid'=>['required','string'],'scans.*.lookup'=>['required','string'],'scans.*.checked_in_at'=>['nullable','date']]);
  return response()->json(['results'=>$s->sync($event,$device,$data['scans'])]);
 }
 public function calendar(string $token,WalletCalendarService $w){
  $t=Ticket::where('token',$token)->with('event')->firstOrFail();
  return response($w->ics($t),200,['Content-Type'=>'text/calendar','Content-Disposition'=>'attachment; filename="soirra-ticket.ics"']);
 }
 public function wallet(string $token,WalletCalendarService $w){
  $t=Ticket::where('token',$token)->with('event')->firstOrFail();
  return response()->json($w->pass($t)+['google_calendar'=>$w->googleCalendarUrl($t)]);
 }
 public function organizer(Request $r,MoneyMovementService $m){
  $events=Event::where('user_id',$r->user()->id)->with(['ticketTiers','promoCodes','customQuestions','upsells'])->latest()->get();
  return view('organizer.gaps',['events'=>$events,'balance'=>$m->balance($r->user()->id),
   'affiliate'=>Affiliate::firstOrCreate(['user_id'=>$r->user()->id],['code'=>'SR'.Str::upper(Str::random(8)),'percent'=>10]),
   'payouts'=>Payout::where('user_id',$r->user()->id)->latest()->get()]);
 }
 public function storeTier(Request $r,Event $event){ $this->own($r,$event);
  $d=$r->validate(['name'=>'required|string|max:80','price_amount'=>'required|numeric|min:0','inventory'=>'nullable|integer|min:1','currency'=>'nullable|string|size:3']);
  $d['price_amount']=(int)round($d['price_amount']*100); $event->ticketTiers()->create($d); return back()->with('status','Tier added.'); }
 public function storePromo(Request $r,Event $event){ $this->own($r,$event);
  $d=$r->validate(['code'=>'required|string|max:40','percent_off'=>'nullable|integer|min:0|max:100','amount_off'=>'nullable|numeric|min:0','max_uses'=>'nullable|integer|min:1','expires_at'=>'nullable|date']);
  $d['code']=Str::upper($d['code']); $d['amount_off']=(int)round(($d['amount_off']??0)*100); $event->promoCodes()->updateOrCreate(['code'=>$d['code']],$d); return back()->with('status','Promo saved.'); }
 public function storeQuestion(Request $r,Event $event){ $this->own($r,$event);
  $event->customQuestions()->create($r->validate(['label'=>'required|string|max:200','type'=>'nullable|in:text,select,checkbox','required'=>'nullable|boolean'])); return back()->with('status','Question added.'); }
 public function storeUpsell(Request $r,Event $event){ $this->own($r,$event);
  $d=$r->validate(['name'=>'required|string|max:120','description'=>'nullable|string','price_amount'=>'required|numeric|min:0','inventory'=>'nullable|integer|min:1']);
  $d['price_amount']=(int)round($d['price_amount']*100); $event->upsells()->create($d); return back()->with('status','Upsell added.'); }
 public function approve(Request $r,Registration $registration){
  $this->own($r,$registration->event);
  abort_unless($registration->status===Registration::STATUS_PENDING_APPROVAL,409);
   $registration->update(['approval_status'=>'approved','status'=>($registration->total_amount??1)===0?Registration::STATUS_CONFIRMED:Registration::STATUS_PENDING]);
  if($registration->isConfirmed()){app(\App\Services\PricingService::class)->reserve($registration);app(\App\Services\PricingService::class)->commission($registration);app(\App\Services\TicketIssuer::class)->issueAll($registration);}
  return back()->with('status','Registration approved.');
 }
 public function reject(Request $r,Registration $registration){ $this->own($r,$registration->event); abort_unless($registration->status===Registration::STATUS_PENDING_APPROVAL,409);
  app(\App\Services\PricingService::class)->release($registration); app(\App\Services\SeatService::class)->release($registration,true); $registration->update(['approval_status'=>'rejected','status'=>Registration::STATUS_CANCELLED]); return back()->with('status','Registration rejected.'); }
 public function storeIntegration(Request $r){
  $d=$r->validate(['provider'=>'required|string|max:40','webhook_url'=>'required|url','events'=>'nullable|array']);
  $secret='whsec_'.Str::random(40);
  Integration::create(['user_id'=>$r->user()->id,'provider'=>$d['provider'],'webhook_url'=>$d['webhook_url'],'secret_hash'=>Hash::make($secret),'events'=>$d['events']??null]);
  return back()->with('status','Integration added. Signing secret (shown once): '.$secret);
 }
 public function requestPayout(Request $r,MoneyMovementService $m){
  $d=$r->validate(['amount'=>'required|numeric|min:1','currency'=>'nullable|string|size:3','bank_code'=>'required|string','account_number'=>'required|string','account_name'=>'required|string']);
  try{$m->requestPayout($r->user()->id,(int)round($d['amount']*100),$d['currency']??'NGN',$d['bank_code'],$d['account_number'],$d['account_name']);}
  catch(\DomainException $e){return back()->withErrors(['amount'=>$e->getMessage()]);}
  return back()->with('status','Payout requested.');
 }
 public function refund(Request $r,Payment $payment,MoneyMovementService $m){
  $this->own($r,$payment->event);
  $d=$r->validate(['amount'=>'required|numeric|min:0.01','reason'=>'nullable|string|max:200']);
  try{$m->refund($payment,(int)round($d['amount']*100),$d['reason']??'Organizer refund');}
  catch(\Throwable $e){return back()->withErrors(['amount'=>$e->getMessage()]);}
  return back()->with('status','Refund processed/requested.');
 }
 public function serviceRequest(Request $r,Event $event){ abort_unless($event->isPublished(),404);
  $d=$r->validate(['type'=>'required|in:mobility,security,management,venue,staffing','details'=>'required|string|max:2000']);
  ServiceRequest::create(['event_id'=>$event->id,'user_id'=>$r->user()?->id]+$d);
  return back()->with('status','Service request sent. Soirra will quote mobility/security/management.');
 }
 public function crypto(Request $r,Payment $payment,GrowthService $g){ $reg=$payment->registration; abort_unless($payment->status===Payment::STATUS_PENDING && (($reg->user_id!==null && $reg->user_id===$r->user()->id) || $r->session()->get('registration_reference')===$reg->reference),403);
  $d=$r->validate(['asset'=>'required|string','network'=>'required|string']);
  try{$c=$g->cryptoCharge($payment,$d['asset'],$d['network']);}catch(\DomainException $e){return back()->withErrors(['asset'=>$e->getMessage()]);}
  return back()->with('status',"Send {$c->amount_crypto} {$c->asset} ({$c->network}) to {$c->address} within 30 minutes.");
 }
 public function cryptoWebhook(Request $r,GrowthService $g){
  abort_unless(hash_equals((string)config('services.crypto.webhook_secret'),(string)$r->header('X-Crypto-Secret'))&&filled(config('services.crypto.webhook_secret')),403);
  $tx=(string)$r->input('tx_hash'); abort_unless($tx!=='',422); if(CryptoCharge::where('tx_hash',$tx)->exists()) return response()->json(['ok'=>true,'duplicate'=>true]); $c=CryptoCharge::where('address',$r->input('address'))->where('status','pending')->where('expires_at','>',now())->latest()->firstOrFail();
  $g->confirmCrypto($c,(string)$r->input('tx_hash')); return response()->json(['ok'=>true]);
 }
 public function seatMap(Event $event,\App\Services\SeatService $s){ abort_unless($event->isPublished(),404); return view('seats.map',['event'=>$event,'map'=>$s->map($event)]); }
 public function seatMapJson(Event $event,\App\Services\SeatService $s){ abort_unless($event->isPublished(),404); return response()->json(['tables'=>$s->map($event)]); }
 public function holdSeats(Request $r,Event $event,\App\Services\SeatService $s){ abort_unless($event->isPublished(),404);
  $d=$r->validate(['seat_ids'=>'required|array|max:21','seat_ids.*'=>'integer']);
  try{$token=$s->hold($event,$d['seat_ids']);}catch(\DomainException $e){return response()->json(['error'=>$e->getMessage()],409);}
  return response()->json(['hold_token'=>$token,'held_minutes'=>10]); }
 public function generateTables(Request $r,Event $event){ $this->own($r,$event);
  $d=$r->validate(['tables'=>'required|integer|min:1|max:200','seats_per_table'=>'required|integer|min:1|max:20','price_amount'=>'nullable|numeric|min:0']);
  \App\Models\EventTable::generate($event,$d['tables'],$d['seats_per_table'],isset($d['price_amount'])?(int)round($d['price_amount']*100):null);
  return back()->with('status','Tables and seats created.'); }
 private function door(Request $r,Event $event):void{ $u=$r->user(); abort_unless($u && ($u->isSuperAdmin()||$u->hasRole('admin')||$event->user_id===$u->id),403); }
 private function own(Request $r,Event $event):void{ abort_unless($r->user()->isSuperAdmin()||$event->user_id===$r->user()->id,403); }
}
