<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoirraRolesHostTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function hostPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Community Meetup',
            'description' => 'A free community gathering for everyone.',
            'event_date' => now()->addDays(14)->toDateString(),
            'start_time' => '16:00',
            'end_time' => '19:00',
            'location' => 'Community Centre',
            'city' => 'Lagos',
            'country' => 'Nigeria',
            'category' => Event::CATEGORIES[0],
            'organizer_name' => 'Test Host',
            'organizer_email' => 'host@example.com',
            'capacity' => 100,
            'event_type' => Event::TYPE_FREE,
            'currency' => 'NGN',
        ], $overrides);
    }

    public function test_any_signed_in_user_can_create_a_free_event_and_it_goes_live(): void
    {
        $user = User::factory()->attendee()->create();

        $this->actingAs($user)->get(route('host.events.create'))->assertOk()
            ->assertSee('Free to create');

        $this->actingAs($user)->post(route('host.events.store'), $this->hostPayload())
            ->assertRedirect(route('host.events.index'));

        $event = Event::sole();
        $this->assertSame(Event::STATUS_PUBLISHED, $event->status);
        $this->assertSame(0, (int) $event->price_amount);
        $this->assertSame(User::ROLE_ORGANIZER, $user->fresh()->role);

        // The new organizer can open the scoped organizer workspace.
        $this->actingAs($user->fresh())->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($user->fresh())->get(route('host.events.index'))->assertOk();
    }

    public function test_paid_events_are_free_to_create_but_reviewed_before_publishing(): void
    {
        $user = User::factory()->attendee()->create();

        $this->actingAs($user)->post(route('host.events.store'), $this->hostPayload([
            'event_type' => Event::TYPE_PAID,
            'price_amount' => 5000,
        ]))->assertRedirect(route('host.events.index'));

        $event = Event::sole();
        $this->assertSame(Event::STATUS_PENDING_REVIEW, $event->status);
        $this->assertSame(User::ROLE_ORGANIZER, $user->fresh()->role);

        // An organizer cannot self-publish their own paid event.
        $this->actingAs($user->fresh())
            ->patch(route('admin.events.status', $event), ['status' => Event::STATUS_PUBLISHED])
            ->assertRedirect();
        $this->assertSame(Event::STATUS_PENDING_REVIEW, $event->fresh()->status);
    }

    public function test_owner_account_is_promoted_to_super_admin_by_the_seeder(): void
    {
        // Peace registered like a normal user: attendee, locked out of /admin.
        $peace = User::factory()->attendee()->create([
            'email' => 'peaceemmieinnovations@gmail.com',
        ]);

        (new SuperAdminSeeder)->run();

        $this->assertSame(User::ROLE_SUPER_ADMIN, $peace->fresh()->role);
        $this->actingAs($peace->fresh())->get(route('admin.dashboard'))->assertOk();
    }

    public function test_unverified_owner_email_registration_is_not_promoted(): void
    {
        $this->post(route('register'), [
            'name' => 'Not Peace',
            'email' => 'peaceemmieinnovations@gmail.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertSame(User::ROLE_ATTENDEE, User::sole()->role);
    }

    public function test_peace_is_the_only_admin_and_super_admin(): void
    {
        $otherSuper = User::factory()->create(['email' => 'peacefolorunso86@gmail.com', 'role' => User::ROLE_SUPER_ADMIN]);
        $otherAdmin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Event::factory()->create(['user_id' => $otherAdmin->id]);

        (new SuperAdminSeeder)->run();

        $this->assertSame(User::ROLE_ATTENDEE, $otherSuper->fresh()->role);
        $this->assertSame(User::ROLE_ORGANIZER, $otherAdmin->fresh()->role);
        $this->assertFalse($otherSuper->fresh()->isSuperAdmin());
        $this->assertFalse($otherAdmin->fresh()->hasAnyRole([User::ROLE_ADMIN]));
        $this->assertSame(1, User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])->count());
        $this->assertSame('peaceemmieinnovations@gmail.com', User::where('role', User::ROLE_SUPER_ADMIN)->sole()->email);
    }

    public function test_attendee_opening_admin_lands_on_host_dashboard_not_403(): void
    {
        $user = User::factory()->attendee()->create();

        $this->actingAs($user)->get('/admin')
            ->assertRedirect(route('host.events.index'))
            ->assertSessionHas('status');
    }
}
