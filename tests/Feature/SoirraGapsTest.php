<?php
namespace Tests\Feature;
use App\Models\{Affiliate,Event,PromoCode,Ticket,TicketTier,User};
use App\Services\{MoneyMovementService,OfflineCheckInService,PricingService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
class SoirraGapsTest extends TestCase{
 use RefreshDatabase;
 private function buyer(array $o=[]):array{return array_merge(['first_name'=>'Peace','last_name'=>'Buyer','email'=>'b@example.test','phone'=>'0800','buyer_attending'=>'1'],$o);}
 public function test_tier_promo_and_upsell_pricing():void{
  Queue::fake(); $e=Event::factory()->paid(10000)->published()->create();
  $tier=TicketTier::create(['event_id'=>$e->id,'name'=>'VIP','price_amount'=>20000,'inventory'=>5]);
  PromoCode::create(['event_id'=>$e->id,'code'=>'HALF','percent_off'=>50]);
  $up=$e->upsells()->create(['name'=>'Merch','price_amount'=>5000]);
  $this->post(route('registrations.store',$e),$this->buyer(['ticket_tier_id'=>$tier->id,'promo_code'=>'half','upsells'=>[['id'=>$up->id,'quantity'=>1]]]))->assertRedirect();
  $this->assertDatabaseHas('registrations',['total_amount'=>15000,'discount_amount'=>10000]); // 20000-10000+5000
 }
 public function test_tier_inventory_blocks_oversell():void{
  Queue::fake(); $e=Event::factory()->free()->published()->create();
  $tier=TicketTier::create(['event_id'=>$e->id,'name'=>'Early','price_amount'=>0,'inventory'=>1,'sold_count'=>1]);
  $this->from(route('registrations.create',$e))->post(route('registrations.store',$e),$this->buyer(['ticket_tier_id'=>$tier->id]))->assertSessionHasErrors('email');
 }
 public function test_approval_required_holds_ticket_until_approved():void{
  Queue::fake(); $host=User::factory()->create(['role'=>'organizer']);
  $e=Event::factory()->free()->published()->create(['user_id'=>$host->id,'requires_approval'=>true]);
  $this->post(route('registrations.store',$e),$this->buyer())->assertRedirect();
  $this->assertDatabaseCount('tickets',0);
  $reg=$e->registrations()->first();
  $this->actingAs($host)->post(route('organizer.approve',$reg))->assertRedirect();
  $this->assertDatabaseCount('tickets',1);
 }
 public function test_offline_sync_idempotent_first_scan_wins():void{
  Queue::fake(); $e=Event::factory()->free()->published()->create();
  $this->post(route('registrations.store',$e),$this->buyer());
  $ticket=Ticket::first(); $svc=app(OfflineCheckInService::class);
  ['device'=>$d1]= $svc->registerDevice($e,null,'Gate 1'); ['device'=>$d2]=$svc->registerDevice($e,null,'Gate 2');
  $scan=['client_uuid'=>'u1','lookup'=>$ticket->token];
  $this->assertSame('checked_in',$svc->sync($e,$d1,[$scan])[0]['result']);
  $this->assertTrue($svc->sync($e,$d1,[$scan])[0]['duplicate_sync']??false);
  $this->assertSame('already_checked_in',$svc->sync($e,$d2,[['client_uuid'=>'u2','lookup'=>$ticket->token]])[0]['result']);
  $manifest=$svc->manifest($e); $this->assertStringNotContainsString($ticket->token,json_encode($manifest));
 }
 public function test_discovery_and_calendar_and_wallet():void{
  Queue::fake(); $e=Event::factory()->free()->published()->create(['city'=>'Lagos','title'=>'Lagos Tech Night']);
  $this->get('/discover?q=Lagos')->assertOk()->assertSee('Lagos Tech Night');
  $this->post(route('registrations.store',$e),$this->buyer());
  $t=Ticket::first();
  $this->get(route('tickets.calendar',$t->token))->assertOk()->assertSee('BEGIN:VCALENDAR');
  $this->get(route('tickets.wallet',$t->token))->assertOk()->assertJsonPath('serialNumber',$t->ticket_number);
 }
 public function test_affiliate_commission_and_fee_cap():void{
  $this->assertSame(75000,app(PricingService::class)->platformFee(4000000));
  Queue::fake(); $aff=Affiliate::create(['user_id'=>User::factory()->create()->id,'code'=>'PEACE10','percent'=>10]);
  $e=Event::factory()->paid(10000)->published()->create();
  // settle path covered via commission service directly on a confirmed registration
  $this->post(route('registrations.store',$e),$this->buyer(['affiliate_code'=>'PEACE10']));
  $reg=$e->registrations()->first(); $reg->update(['status'=>'confirmed']);
  $c=app(PricingService::class)->commission($reg);
  $this->assertSame(1000,$c->amount);
 }
 public function test_payout_balance_blocks_overdraw():void{
  $host=User::factory()->create(['role'=>'organizer']);
  $this->expectException(\DomainException::class);
  app(MoneyMovementService::class)->requestPayout($host->id,1000,'NGN','058','0123456789','Peace');
 }

 public function test_group_table_seats_each_guest_own_qr():void{
  Queue::fake(); $e=Event::factory()->free()->published()->create();
  \App\Models\EventTable::generate($e,2,4);
  $seats=\App\Models\TableSeat::orderBy('id')->take(3)->pluck('id')->all();
  $this->get(route('events.seats',$e))->assertOk()->assertSee('Table 1')->assertSee('Available');
  $this->post(route('registrations.store',$e),$this->buyer(['seat_ids'=>$seats,
   'attendees'=>[['first_name'=>'G','last_name'=>'One','email'=>'one@example.test'],['first_name'=>'G','last_name'=>'Two','email'=>'two@example.test']]]))->assertRedirect();
  $tickets=Ticket::orderBy('id')->get(); $this->assertCount(3,$tickets);
  $this->assertSame(['T1-S1','T1-S2','T1-S3'],$tickets->pluck('seat_label')->all());
  $this->assertSame(3,$tickets->pluck('token')->unique()->count());
  $this->assertSame(3,\App\Models\TableSeat::where('status','sold')->count());
  // Taken seat cannot be booked again.
  $this->from(route('registrations.create',$e))->post(route('registrations.store',$e),
   $this->buyer(['email'=>'x@example.test','seat_ids'=>[$seats[0]]]))->assertSessionHasErrors('email');
 }
 public function test_seat_hold_blocks_others():void{
  $e=Event::factory()->free()->published()->create(); \App\Models\EventTable::generate($e,1,4);
  $id=\App\Models\TableSeat::first()->id;
  $this->postJson(route('events.seats.hold',$e),['seat_ids'=>[$id]])->assertOk()->assertJsonStructure(['hold_token']);
  $this->postJson(route('events.seats.hold',$e),['seat_ids'=>[$id]])->assertStatus(409);
 }
}
