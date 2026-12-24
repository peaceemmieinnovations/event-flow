<?php
namespace App\Services;
use App\Models\{Affiliate,AffiliateCommission,Event,PromoCode,Registration,TicketTier,Upsell};
use Illuminate\Support\Facades\DB;
class PricingService {
 /** Quote in minor units. Tier price replaces event price; a free event has no base price, but paid tiers/tables/upsells still charge. Promo discounts tickets only. Tables are charged once per table per order (Peace: per-table). */
 public function quote(Event $event,int $qty,?TicketTier $tier=null,?PromoCode $promo=null,array $upsells=[],array $tables=[]):array{
  $unit=$tier? (int)$tier->price_amount : ($event->isPaid() ? (int)($event->price_amount??0) : 0);
  $subtotal=$unit*max(1,$qty); $discount=0;
  if($promo&&$promo->usable()) $discount=min($subtotal,intdiv($subtotal*(int)$promo->percent_off,100)+(int)$promo->amount_off);
  $upsellTotal=0; foreach($upsells as $u){$upsellTotal+=(int)$u['model']->price_amount*(int)$u['quantity'];}
  $tableTotal=0; $seen=[]; foreach($tables as $t){ $id=is_object($t)?$t->id:($t['id']??null); if($id!==null&&isset($seen[$id])) continue; if($id!==null)$seen[$id]=true; $tableTotal+=(int)(is_object($t)?$t->price_amount:($t['price_amount']??0)); }
  return ['unit'=>$unit,'subtotal'=>$subtotal,'discount'=>$discount,'upsells'=>$upsellTotal,'tables'=>$tableTotal,'total'=>max(0,$subtotal-$discount+$upsellTotal+$tableTotal),'currency'=>$tier->currency??$event->currency??'NGN'];
 }
 /** Reserve tier/promo/upsell inventory at checkout so pending orders cannot oversell. Idempotent. */
 public function reserve(Registration $r):void{ DB::transaction(function()use($r){
  $locked=Registration::whereKey($r->id)->lockForUpdate()->first(); if(!$locked||$locked->inventory_reserved_at) return;
  if($locked->ticket_tier_id) TicketTier::whereKey($locked->ticket_tier_id)->increment('sold_count',$locked->quantity);
  if($locked->promo_code_id) PromoCode::whereKey($locked->promo_code_id)->increment('used_count');
  foreach($locked->upsellItems as $i){ Upsell::whereKey($i->upsell_id)->increment('sold_count',$i->quantity); }
  $locked->update(['inventory_reserved_at'=>now()]); $r->inventory_reserved_at=$locked->inventory_reserved_at;
 });}
 /** Release a reservation on expiry/cancel/reject/full refund. Idempotent, never below zero. */
 public function release(Registration $r):void{ DB::transaction(function()use($r){
  $locked=Registration::whereKey($r->id)->lockForUpdate()->first(); if(!$locked||!$locked->inventory_reserved_at) return;
  if($locked->ticket_tier_id) TicketTier::whereKey($locked->ticket_tier_id)->where('sold_count','>=',$locked->quantity)->decrement('sold_count',$locked->quantity);
  if($locked->promo_code_id) PromoCode::whereKey($locked->promo_code_id)->where('used_count','>',0)->decrement('used_count');
  foreach($locked->upsellItems as $i){ Upsell::whereKey($i->upsell_id)->where('sold_count','>=',$i->quantity)->decrement('sold_count',$i->quantity); }
  $locked->update(['inventory_reserved_at'=>null]); $r->inventory_reserved_at=null;
 });}
 public function commission(Registration $r):?AffiliateCommission{
  if(!$r->affiliate_code||!($r->total_amount>0)) return null;
  $a=Affiliate::where('code',$r->affiliate_code)->where('active',true)->first(); if(!$a) return null;
  $percent=$r->event->affiliate_percent>0?(int)$r->event->affiliate_percent:(int)$a->percent;
  return AffiliateCommission::firstOrCreate(['registration_id'=>$r->id],['affiliate_id'=>$a->id,'amount'=>intdiv((int)$r->total_amount*$percent,100),'currency'=>$r->event->currency??'NGN','status'=>'pending']);
 }
 /** Soirra fee (Peace approved): 2.5% + NGN50 capped NGN750, per order. */
 public function platformFee(int $totalMinor):int{ return $totalMinor<=0?0:min(75000,intdiv($totalMinor*25,1000)+5000); }
}
