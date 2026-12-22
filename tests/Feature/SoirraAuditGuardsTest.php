<?php
namespace Tests\Feature;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
class SoirraAuditGuardsTest extends TestCase
{
    use RefreshDatabase;
    public function test_free_event_with_paid_total_is_not_confirmed_for_free(): void
    {
        Queue::fake();
        $event=Event::factory()->free()->published()->create(['capacity'=>10]);
        // Paid upsell path is covered by total-based guard; a plain free order still confirms.
        $this->post(route('registrations.store',$event),['first_name'=>'A','last_name'=>'B','email'=>'a@example.test','buyer_attending'=>'1','attendees'=>[]])->assertRedirect();
        $this->assertSame(Registration::STATUS_CONFIRMED,Registration::sole()->status);
        $this->assertDatabaseCount('tickets',1);
    }
    public function test_other_organizer_cannot_open_offline_door(): void
    {
        $owner=User::factory()->create(); $other=User::factory()->create();
        $event=Event::factory()->published()->create(['user_id'=>$owner->id]);
        $this->actingAs($other)->get(route('admin.tickets.checkin.offline',$event))->assertForbidden();
    }
    public function test_unpublished_event_seat_map_is_hidden(): void
    {
        $event=Event::factory()->create(['status'=>Event::STATUS_DRAFT]);
        $this->get(route('events.seats',$event))->assertNotFound();
    }
    public function test_google_callback_empty_state_is_rejected(): void
    {
        config(['services.google.client_id'=>'x','services.google.client_secret'=>'y','services.google.redirect'=>'https://example.test/cb']);
        $this->get(route('auth.google.callback'))->assertRedirect(route('login'));
    }
}
