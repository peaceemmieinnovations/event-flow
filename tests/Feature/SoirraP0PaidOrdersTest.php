<?php
namespace Tests\Feature;
use App\Models\{Event,EventTable,PromoCode,Registration,TableSeat,TicketTier};
use App\Services\{ExpirePendingService,PricingService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
class SoirraP0PaidOrdersTest extends TestCase{
 use RefreshDatabase;
 private function buyer(array $o=[]):array{return array_merge(['first_name'=>'Peace','last_name'=>'Buyer','email'=>'b@example.test','buyer_attending'=>'1'],$o);}
 public function test_free_event_paid_tier_still_charges():void{
  Queue::fake(); $e=Event::factory()->free()->published()->create();
  $tier=TicketTier::create(['event_id'=>$e->id,'name'=>'VIP','price_amount'=>20000,'inventory'=>5]);
  $this->post(route('registrations.store',$e),$this->buyer(['ticket_tier_id'=>$tier->id]));
  $this->assertDatabaseHas('registrations',['total_amount'=>20000,'status'=>Registration::STATUS_PENDING]);
  $this->assertDatabaseCount('tickets',0);
 }
 public function test_table_charged_once_per_table():void{
  Queue::fake(); $e=Event::factory()->free()->published()->create();
  EventTable::generate($e,1,4,500000);
  $seats=TableSeat::orderBy('id')->take(2)->pluck('id')->all();
  $this->post(route('registrations.store',$e),$this->buyer(['seat_ids'=>$seats,'attendees'=>[['first_name'=>'G','last_name'=>'One','email'=>'one@example.test']]]));
  $this->assertDatabaseHas('registrations',['total_amount'=>500000,'status'=>Registration::STATUS_PENDING]);
 }
 public function test_pending_order_reserves_tier_and_promo_no_oversell():void{
  Queue::fake(); $e=Event::factory()->paid(10000)->published()->create();
  $tier=TicketTier::create(['event_id'=>$e->id,'name'=>'Early','price_amount'=>10000,'inventory'=>1]);
  PromoCode::create(['event_id'=>$e->id,'code'=>'ONE','percent_off'=>10,'max_uses'=>1]);
  $this->post(route('registrations.store',$e),$this->buyer(['ticket_tier_id'=>$tier->id,'promo_code'=>'ONE']));
  $this->assertSame(1,$tier->fresh()->sold_count);
  $this->from(route('registrations.create',$e))->post(route('registrations.store',$e),
   $this->buyer(['email'=>'x@example.test','ticket_tier_id'=>$tier->id,'promo_code'=>'ONE']))->assertSessionHasErrors('email');
  $this->assertDatabaseCount('registrations',1);
 }
 public function test_expiry_releases_inventory_and_seats():void{
  Queue::fake(); $e=Event::factory()->paid(10000)->published()->create();
  $tier=TicketTier::create(['event_id'=>$e->id,'name'=>'Early','price_amount'=>10000,'inventory'=>1]);
  EventTable::generate($e,1,4);
  $seat=TableSeat::first()->id;
  $this->post(route('registrations.store',$e),$this->buyer(['ticket_tier_id'=>$tier->id,'seat_ids'=>[$seat]]));
  Registration::query()->update(['registered_at'=>now()->subMinutes(31)]);
  $this->assertSame(1,app(ExpirePendingService::class)->expireAll());
  $this->assertSame(0,$tier->fresh()->sold_count);
  $this->assertSame('available',TableSeat::find($seat)->status);
  $this->assertDatabaseHas('registrations',['status'=>Registration::STATUS_CANCELLED]);
 }
 public function test_fee_two_point_five_plus_50_capped_750():void{
  $p=app(PricingService::class);
  $this->assertSame(0,$p->platformFee(0));
  $this->assertSame(7500,$p->platformFee(100000)); // NGN1000 -> 25+50
  $this->assertSame(75000,$p->platformFee(10000000));
 }
}
