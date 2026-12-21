<?php
namespace App\Services;
use App\Models\{Affiliate,AffiliateCommission,Event,PromoCode,Registration,TicketTier,Upsell};
use Illuminate\Support\Facades\DB;
class PricingService {
 /** Quote in minor units. Tier price replaces event price; promo discounts tickets only; upsells added. */
 public function quote(Event $event,int $qty,?TicketTier $tier=null,?PromoCode $promo=null,array $upsells=[]):array{
  $unit=$tier? (int)$tier->price_amount : (int)($event->price_amount??0);
  $subtotal=$unit*max(1,$qty); $discount=0;
  if($promo&&$promo->usable()) $discount=min($subtotal,intdiv($subtotal*(int)$promo->percent_off,100)+(int)$promo->amount_off);
  $upsellTotal=0; foreach($upsells as $u){$upsellTotal+=(int)$u['model']->price_amount*(int)$u['quantity'];}
  return ['unit'=>$unit,'subtotal'=>$subtotal,'discount'=>$discount,'upsells'=>$upsellTotal,'total'=>max(0,$subtotal-$discount+$upsellTotal),'currency'=>$tier->currency??$event->currency??'NGN'];
 }
 public function reserve(Registration $r):void{ DB::transaction(function()use($r){
  if($r->ticket_tier_id) TicketTier::whereKey($r->ticket_tier_id)->increment('sold_count',$r->quantity);
  if($r->promo_code_id) PromoCode::whereKey($r->promo_code_id)->increment('used_count');
  foreach($r->upsellItems??[] as $i){ Upsell::whereKey($i->upsell_id)->increment('sold_count',$i->quantity); }
 });}
 public function commission(Registration $r):?AffiliateCommission{
  if(!$r->affiliate_code||!($r->total_amount>0)) return null;
  $a=Affiliate::where('code',$r->affiliate_code)->where('active',true)->first(); if(!$a) return null;
  $percent=$r->event->affiliate_percent>0?(int)$r->event->affiliate_percent:(int)$a->percent;
  return AffiliateCommission::firstOrCreate(['registration_id'=>$r->id],['affiliate_id'=>$a->id,'amount'=>intdiv((int)$r->total_amount*$percent,100),'currency'=>$r->event->currency??'NGN','status'=>'pending']);
 }
 /** Soirra fee: 2.5% + 50 major capped 750 major, per order. */
 public function platformFee(int $totalMinor):int{ return $totalMinor<=0?0:min(75000,intdiv($totalMinor*25,1000)+5000); }
}
