<?php

namespace Tests\Feature;

use App\Models\{CustomQuestion, Event, EventTable, PromoCode, Registration, TableSeat, TicketTier};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CheckoutFieldsTest extends TestCase
{
    use RefreshDatabase;

    private function buyer(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Peace', 'last_name' => 'Buyer',
            'email' => 'buyer@example.test', 'phone' => '0800',
            'buyer_attending' => '1',
        ], $overrides);
    }

    private function stockedEvent(): array
    {
        $event = Event::factory()->paid(10000)->published()->create();
        $tier = TicketTier::create(['event_id' => $event->id, 'name' => 'VIP', 'price_amount' => 10000, 'inventory' => 10]);
        PromoCode::create(['event_id' => $event->id, 'code' => 'HALF', 'percent_off' => 50]);
        $meal = CustomQuestion::create(['event_id' => $event->id, 'label' => 'Meal choice', 'type' => 'select', 'required' => true, 'options' => ['Rice', 'Pasta']]);
        $shirt = CustomQuestion::create(['event_id' => $event->id, 'label' => 'Shirt size', 'type' => 'text']);
        $agree = CustomQuestion::create(['event_id' => $event->id, 'label' => 'I agree to photos', 'type' => 'checkbox', 'required' => true]);
        $upsell = $event->upsells()->create(['name' => 'Merch pack', 'price_amount' => 5000, 'inventory' => 3]);
        EventTable::generate($event, 1, 4);

        return compact('event', 'tier', 'meal', 'shirt', 'agree', 'upsell');
    }

    public function test_checkout_form_renders_every_field(): void
    {
        ['event' => $event, 'tier' => $tier, 'meal' => $meal, 'upsell' => $upsell] = $this->stockedEvent();

        $this->get(route('registrations.create', $event))
            ->assertOk()
            ->assertSee('name="ticket_tier_id"', false)
            ->assertSee('value="'.$tier->id.'"', false)
            ->assertSee('name="promo_code"', false)
            ->assertSee('name="answers['.$meal->id.']"', false)
            ->assertSee('Rice')
            ->assertSee('name="upsells[0][id]"', false)
            ->assertSee('value="'.$upsell->id.'"', false)
            ->assertSee('name="upsells[0][quantity]"', false)
            ->assertSee('name="seat_ids[]"', false)
            ->assertSee('T1-S1')
            ->assertSee('name="hold_token"', false)
            ->assertSee('Order summary');
    }

    public function test_full_checkout_with_tier_promo_answers_upsell_and_seats(): void
    {
        Queue::fake();
        ['event' => $event, 'tier' => $tier, 'meal' => $meal, 'shirt' => $shirt, 'agree' => $agree, 'upsell' => $upsell] = $this->stockedEvent();
        $seats = TableSeat::orderBy('id')->take(2)->pluck('id')->all();

        $this->post(route('registrations.store', $event), $this->buyer([
            'ticket_tier_id' => $tier->id,
            'promo_code' => ' half ',
            'answers' => [$meal->id => 'Rice', $shirt->id => 'L', $agree->id => '1', 99999 => 'strip me'],
            'upsells' => [['id' => $upsell->id, 'quantity' => 1], ['id' => $upsell->id, 'quantity' => 0]],
            'seat_ids' => $seats,
            'attendees' => [['first_name' => 'Guest', 'last_name' => 'One', 'email' => 'guest@example.test']],
        ]))->assertRedirect();

        $registration = Registration::firstOrFail();
        // 2 x 10000 tier, 50% promo on tickets, + 5000 upsell.
        $this->assertSame(15000, $registration->total_amount);
        $this->assertSame(10000, $registration->discount_amount);
        $this->assertSame($tier->id, $registration->ticket_tier_id);
        $this->assertSame('Rice', $registration->answers[$meal->id]);
        $this->assertSame('L', $registration->answers[$shirt->id]);
        $this->assertTrue($registration->answers[$agree->id]);
        $this->assertArrayNotHasKey(99999, $registration->answers);
        $this->assertSame($seats, $registration->seat_ids);
        $this->assertDatabaseHas('registration_upsells', [
            'registration_id' => $registration->id, 'upsell_id' => $upsell->id,
            'quantity' => 1, 'amount' => 5000,
        ]);
        $this->assertSame(2, TableSeat::where('status', 'reserved')->count());
    }

    public function test_tier_is_required_when_event_has_tiers(): void
    {
        Queue::fake();
        ['event' => $event] = $this->stockedEvent();
        $seats = TableSeat::orderBy('id')->take(1)->pluck('id')->all();

        $this->from(route('registrations.create', $event))
            ->post(route('registrations.store', $event), $this->buyer(['seat_ids' => $seats]))
            ->assertSessionHasErrors('email');
        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_invalid_answers_and_upsells_are_rejected(): void
    {
        Queue::fake();
        ['event' => $event, 'tier' => $tier, 'meal' => $meal, 'agree' => $agree, 'upsell' => $upsell] = $this->stockedEvent();
        $seats = TableSeat::orderBy('id')->take(1)->pluck('id')->all();
        $base = $this->buyer(['ticket_tier_id' => $tier->id, 'seat_ids' => $seats]);

        // Select answer outside its options.
        $this->from(route('registrations.create', $event))
            ->post(route('registrations.store', $event), array_merge($base, [
                'answers' => [$meal->id => 'Sushi', $agree->id => '1'],
            ]))->assertSessionHasErrors('email');

        // Required checkbox left unticked.
        $this->from(route('registrations.create', $event))
            ->post(route('registrations.store', $event), array_merge($base, [
                'answers' => [$meal->id => 'Rice', $agree->id => '0'],
            ]))->assertSessionHasErrors('email');

        // Upsell quantity above inventory.
        $this->from(route('registrations.create', $event))
            ->post(route('registrations.store', $event), array_merge($base, [
                'answers' => [$meal->id => 'Rice', $agree->id => '1'],
                'upsells' => [['id' => $upsell->id, 'quantity' => 4]],
            ]))->assertSessionHasErrors('email');

        // Upsell from another event / unknown id.
        $this->from(route('registrations.create', $event))
            ->post(route('registrations.store', $event), array_merge($base, [
                'answers' => [$meal->id => 'Rice', $agree->id => '1'],
                'upsells' => [['id' => 99999, 'quantity' => 1]],
            ]))->assertSessionHasErrors('email');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_seats_required_one_per_attendee_when_tables_exist(): void
    {
        Queue::fake();
        ['event' => $event, 'tier' => $tier, 'meal' => $meal, 'agree' => $agree] = $this->stockedEvent();
        $base = $this->buyer([
            'ticket_tier_id' => $tier->id,
            'answers' => [$meal->id => 'Rice', $agree->id => '1'],
        ]);
        $seat = TableSeat::first()->id;

        // No seat picked.
        $this->from(route('registrations.create', $event))
            ->post(route('registrations.store', $event), $base)
            ->assertSessionHasErrors('email');

        // Same seat picked twice for two people.
        $this->from(route('registrations.create', $event))
            ->post(route('registrations.store', $event), array_merge($base, [
                'seat_ids' => [$seat, $seat],
                'attendees' => [['first_name' => 'G', 'last_name' => 'One', 'email' => 'g@example.test']],
            ]))->assertSessionHasErrors('email');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_buyer_can_buy_for_guest_only(): void
    {
        Queue::fake();
        $event = Event::factory()->free()->published()->create();

        $this->post(route('registrations.store', $event), $this->buyer([
            'buyer_attending' => '0',
            'attendees' => [['first_name' => 'Guest', 'last_name' => 'Only', 'email' => 'only@example.test']],
        ]))->assertRedirect();

        $registration = Registration::firstOrFail();
        $this->assertFalse((bool) $registration->buyer_attending);
        $this->assertSame(1, $registration->quantity);
        $this->assertSame('only@example.test', $registration->attendeeList()[0]['email']);
    }
}
