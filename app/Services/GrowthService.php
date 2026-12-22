<?php
namespace App\Services;
use App\Models\{CryptoCharge,Event,Integration,IntegrationDelivery,Payment};
use Illuminate\Support\Facades\Http;
class GrowthService{
 public function discovery(array $f){
  $q=Event::published()->upcoming()->withCount(['registrations as sold'=>fn($x)=>$x->whereIn('status',['confirmed','attended'])]);
  if(!empty($f['q'])) $q->where(fn($x)=>$x->where('title','like','%'.$f['q'].'%')->orWhere('description','like','%'.$f['q'].'%')->orWhere('city','like','%'.$f['q'].'%'));
  foreach(['city','category','currency','format'] as $k) if(!empty($f[$k])) $q->where($k,$f[$k]);
  if(($f['price']??'')==='free') $q->where('event_type','free');
  if(($f['price']??'')==='paid') $q->where('event_type','paid');
  if(!empty($f['date'])) $q->whereDate('event_date',$f['date']);
  return match($f['sort']??'trending'){ 'soonest'=>$q->orderBy('event_date'), 'newest'=>$q->latest(),
   default=>$q->orderByDesc('is_featured')->orderByDesc('sold')->orderBy('event_date') };
 }
 /** Signed webhook integrations (Zapier/Make/custom). Secret stored hashed; signing uses per-integration key derived at creation returned once by controller. */
 public function dispatch(int $userId,string $name,array $payload,?string $signingKey=null):int{
  $count=0;
  foreach(Integration::where('user_id',$userId)->where('active',true)->get() as $i){
   if($i->events&&!in_array($name,$i->events,true)) continue;
   $body=json_encode(['event'=>$name,'data'=>$payload,'sent_at'=>now()->toIso8601String()]);
   try{ $res=Http::timeout(10)->withHeaders(['Content-Type'=>'application/json','X-Soirra-Event'=>$name,
     'X-Soirra-Signature'=>$signingKey?hash_hmac('sha256',$body,$signingKey):''])->withBody($body,'application/json')->post($i->webhook_url);
    IntegrationDelivery::create(['integration_id'=>$i->id,'event_name'=>$name,'payload'=>$payload,'response_status'=>$res->status(),'status'=>$res->successful()?'delivered':'failed']);
   }catch(\Throwable){ IntegrationDelivery::create(['integration_id'=>$i->id,'event_name'=>$name,'payload'=>$payload,'status'=>'failed']); }
   $count++;
  } return $count;
 }
 /** Crypto charge against configured treasury addresses (USDT/USDC/BTC/ETH). Confirmation via webhook secret or manual tx verify. */
 public function cryptoCharge(Payment $p,string $asset,string $network):CryptoCharge{
  $address=config('services.crypto.addresses.'.strtolower($asset).'_'.strtolower($network));
  if(!filled($address)) throw new \DomainException('Crypto payments are not configured for '.$asset.' on '.$network.'.');
  $rate=(float)config('services.crypto.rates.'.strtolower($asset),0);
  if($rate<=0) throw new \DomainException('Crypto rate is not configured for '.$asset.'.'); $major=$p->amount/100; $crypto=$rate>0?rtrim(rtrim(number_format($major/$rate,8,'.',''),'0'),'.'):(string)$major;
  return CryptoCharge::create(['payment_id'=>$p->id,'asset'=>strtoupper($asset),'network'=>$network,'address'=>$address,'amount_crypto'=>$crypto,'expires_at'=>now()->addMinutes(30)]);
 }
 public function confirmCrypto(CryptoCharge $c,string $txHash):CryptoCharge{
  $c->update(['status'=>'confirmed','tx_hash'=>$txHash]);
  $p=$c->payment; if($p->status!==Payment::STATUS_SUCCESSFUL){
   app(PaymentProcessor::class)->settle($p,['status'=>'success','reference'=>$p->reference,'amount'=>$p->amount,'currency'=>$p->currency,'channel'=>'crypto']);
  } return $c;
 }
}
