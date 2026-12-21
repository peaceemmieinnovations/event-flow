<?php
namespace App\Services;
use App\Models\{AffiliateCommission,Payment,Payout,Refund,Registration};
use Illuminate\Support\Facades\Http; use Illuminate\Support\Str;
class MoneyMovementService{
 public function __construct(private PricingService $pricing){}
 /** Organizer available balance: successful payments - platform fees - refunds - affiliate commissions - payouts. */
 public function balance(int $userId,string $currency='NGN'):int{
  $payments=Payment::where('status',Payment::STATUS_SUCCESSFUL)->where('currency',$currency)
   ->whereHas('event',fn($q)=>$q->where('user_id',$userId))->get();
  $gross=(int)$payments->sum('amount');
  $fees=$payments->sum(fn(Payment $p)=>$this->pricing->platformFee((int)$p->amount));
  $refunds=(int)Refund::whereIn('status',['approved','processed'])->where('currency',$currency)
   ->whereHas('registration.event',fn($q)=>$q->where('user_id',$userId))->sum('amount');
  $commissions=(int)AffiliateCommission::whereIn('status',['pending','approved'])->where('currency',$currency)
   ->whereHas('registration.event',fn($q)=>$q->where('user_id',$userId))->sum('amount');
  $payouts=(int)Payout::where('user_id',$userId)->where('currency',$currency)
   ->whereIn('status',['requested','approved','processing','paid'])->sum('amount');
  return max(0,$gross-$fees-$refunds-$commissions-$payouts);
 }
 public function requestPayout(int $userId,int $amount,string $currency,string $bank,string $account,string $name):Payout{
  if($amount<=0||$amount>$this->balance($userId,$currency)) throw new \DomainException('Amount exceeds available balance.');
  return Payout::create(['user_id'=>$userId,'amount'=>$amount,'currency'=>$currency,'bank_code'=>$bank,'account_number'=>$account,'account_name'=>$name,'reference'=>'PO-'.Str::upper(Str::random(12)),'status'=>'requested']);
 }
 /** Paystack transfer; needs PAYSTACK_SECRET_KEY + recipient creation. Honest failure if unconfigured. */
 public function processPayout(Payout $p):Payout{
  $secret=config('services.paystack.secret_key');
  if(!filled($secret)){ $p->update(['status'=>'approved']); return $p; } // queued for manual/bank processing
  $recipient=Http::withToken($secret)->acceptJson()->post('https://api.paystack.co/transferrecipient',[
   'type'=>'nuban','name'=>$p->account_name,'account_number'=>$p->account_number,'bank_code'=>$p->bank_code,'currency'=>$p->currency])->throw()->json('data.recipient_code');
  $res=Http::withToken($secret)->acceptJson()->post('https://api.paystack.co/transfer',[
   'source'=>'balance','amount'=>$p->amount,'recipient'=>$recipient,'reference'=>$p->reference,'reason'=>'Soirra payout'])->throw()->json('data');
  $p->update(['status'=>(($res['status']??'')==='success')?'paid':'processing','gateway_reference'=>$res['transfer_code']??null,'paid_at'=>(($res['status']??'')==='success')?now():null]);
  return $p;
 }
 public function refund(Payment $payment,int $amount,string $reason):Refund{
  if($payment->status!==Payment::STATUS_SUCCESSFUL) throw new \DomainException('Only successful payments can be refunded.');
  $already=(int)Refund::where('payment_id',$payment->id)->whereIn('status',['approved','processed'])->sum('amount');
  if($amount<=0||$already+$amount>$payment->amount) throw new \DomainException('Refund exceeds payment.');
  $refund=Refund::create(['payment_id'=>$payment->id,'registration_id'=>$payment->registration_id,'amount'=>$amount,'currency'=>$payment->currency,'reason'=>$reason,'status'=>'requested']);
  $secret=config('services.paystack.secret_key');
  if(filled($secret)&&$payment->gateway==='paystack'){
   $data=Http::withToken($secret)->acceptJson()->post('https://api.paystack.co/refund',[
    'transaction'=>$payment->reference,'amount'=>$amount,'customer_note'=>$reason])->throw()->json('data');
   $refund->update(['status'=>'processed','gateway_reference'=>(string)($data['id']??'')]);
   if($already+$amount>=$payment->amount){ $payment->update(['status'=>Payment::STATUS_REFUNDED]);
     $payment->registration->update(['status'=>Registration::STATUS_CANCELLED]);
     $payment->registration->tickets()->update(['status'=>'cancelled']); }
  }
  return $refund;
 }
}
