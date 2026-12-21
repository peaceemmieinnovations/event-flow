<?php

namespace Tests\Feature;

use App\Models\CommunicationLog;
use App\Models\Event;
use App\Models\EventPlan;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use App\Services\CheckInService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class GroupTicketsPlannerTest extends TestCase
{
    use RefreshDatabase;

    private function buyer(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Peace', 'last_name' => 'Buyer',
            'email' => 'buyer@example.test', 'phone' => '+2348000000000',
            'buyer_attending' => '1',
            'attendees' => [
                ['first_name' => 'Guest', 'last_name' => 'One', 'email' => 'one@example.test'],
                ['first_name' => 'Guest', 'last_name' => 'Two', 'email' => 'two@example.test'],
            ],
        ], $overrides);
    }

    public function test_buyer_gets_own_ticket_and_each_guest_gets_theirs(): void
    {
        Queue::fake();
        $event = Event::factory()->free()->published()->create(['capacity' => 10]);

        $this->post(route('registrations.store', $event), $this->buyer())->assertRedirect();

        $this->assertDatabaseCount('tickets', 3);
        $tickets = Ticket::all();
        $this->assertSame(
            ['buyer@example.test', 'one@example.test', 'two@example.test'],
            $tickets->pluck('attendee_email')->sort()->values()->all(),
        );
        $this->assertSame(3, $tickets->pluck('token')->unique()->count());
        $this->assertSame(3, $event->fresh()->registeredCount());
        // Each attendee emailed their own ticket.
        $this->assertSame(3, CommunicationLog::where('type', CommunicationLog::TYPE_TICKET_ISSUED)->count());
    }

    public function test_buying_only_for_others_issues_no_buyer_ticket(): void
    {
        Queue::fake();
        $event = Event::factory()->free()->published()->create();

        $this->post(route('registrations.store', $event),
            $this->buyer(['buyer_attending' => '0']))->assertRedirect();

        $this->assertDatabaseCount('tickets', 2);
        $this->assertDatabaseMissing('tickets', ['attendee_email' => 'buyer@example.test']);
    }

    public function test_group_order_cannot_exceed_capacity(): void
    {
        Queue::fake();
        $event = Event::factory()->free()->published()->create(['capacity' => 2]);

        $this->from(route('registrations.create', $event))
            ->post(route('registrations.store', $event), $this->buyer())
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_paid_group_order_charges_per_attendee(): void
    {
        Queue::fake();
        $event = Event::factory()->paid(10_000)->published()->create();

        config(['services.paystack.secret_key' => 'sk_test_soirra']);
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response([
            'data' => ['authorization_url' => 'https://checkout.paystack.com/abc'],
        ])]);
        $this->post(route('registrations.store', $event), $this->buyer())
            ->assertRedirect('https://checkout.paystack.com/abc');

        $payment = Payment::sole();
        $this->assertSame(30_000, $payment->amount);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_attendee_claims_and_transfers_own_ticket(): void
    {
        Queue::fake();
        $event = Event::factory()->free()->published()->create();
        $this->post(route('registrations.store', $event), $this->buyer());

        $guest = Ticket::where('attendee_email', 'one@example.test')->sole();
        $user = User::factory()->create(['email' => 'one@example.test']);

        $this->actingAs($user)
            ->post(route('tickets.claim', $guest->token))
            ->assertRedirect(route('attendee.tickets.show', $guest->token));
        $this->assertSame($user->id, $guest->fresh()->user_id);

        $oldToken = $guest->token;
        $this->post(route('tickets.transfer', $oldToken), [
            'first_name' => 'New', 'last_name' => 'Person', 'email' => 'new@example.test',
        ])->assertRedirect();

        $guest->refresh();
        $this->assertSame('new@example.test', $guest->attendee_email);
        $this->assertNull($guest->user_id);
        $this->assertNotSame($oldToken, $guest->token);
        $this->get(route('tickets.show', $oldToken))->assertNotFound();
        $this->get(route('tickets.show', $guest->token))->assertOk()->assertSee('New Person');
    }

    public function test_each_attendee_checks_in_separately(): void
    {
        Queue::fake();
        $event = Event::factory()->free()->published()->create();
        $this->post(route('registrations.store', $event), $this->buyer());

        $service = app(CheckInService::class);
        foreach (Ticket::all() as $ticket) {
            $result = $service->checkIn($event, $ticket->token);
            $this->assertSame(CheckInService::STATE_CHECKED_IN, $result['state']);
            $this->assertSame($ticket->attendeeName(), $result['attendee']);
        }
        $this->assertSame('attended', $event->registrations()->sole()->status);
    }

    public function test_ai_planner_builds_budget_vendors_timeline_and_event(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('planner.store'), [
            'title' => 'Lagos Creators Night', 'event_type' => 'concert',
            'guest_count' => 200, 'budget' => 1_000_000, 'currency' => 'NGN',
            'city' => 'Lagos', 'event_date' => now()->addDays(40)->toDateString(),
        ])->assertRedirect();

        $plan = EventPlan::sole();
        $this->assertSame('template', $plan->ai_provider);
        $this->assertNotEmpty($plan->plan['ticket_strategy']['tiers']);
        $this->assertGreaterThan(0, $plan->tasks()->count());
        $this->assertGreaterThan(0, $plan->budgetItems()->count());
        $this->assertGreaterThan(0, $plan->vendors()->count());

        $this->actingAs($user)->get(route('planner.show', $plan))->assertOk()
            ->assertSee('Ticket pricing')->assertSee('Vendors');

        $this->actingAs($user)->post(route('planner.convert', $plan))->assertRedirect();
        $this->assertNotNull($plan->fresh()->event_id);
        $this->assertSame(Event::STATUS_PENDING_REVIEW, $plan->fresh()->event->status);
    }

    public function test_organizer_cannot_touch_another_organizers_event(): void
    {
        $owner = User::factory()->organizer()->create();
        $other = User::factory()->organizer()->create();
        $event = Event::factory()->published()->create(['user_id' => $owner->id]);

        $this->actingAs($other)->get(route('admin.events.edit', $event))->assertForbidden();
        $this->actingAs($owner)->get(route('admin.events.edit', $event))->assertOk();
    }

    public function test_password_reset_flow_is_available(): void
    {
        $this->get(route('password.request'))->assertOk();
        $this->get(route('login'))->assertOk()->assertSee('Forgot your password?');
    }
}
