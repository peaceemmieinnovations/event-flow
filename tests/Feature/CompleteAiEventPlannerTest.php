<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompleteAiEventPlannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_idea_becomes_complete_event_package(): void
    {
        $user = User::factory()->organizer()->create();

        $this->actingAs($user)->post(route('planner.store'), [
            'title' => 'Lagos Creators Night',
            'idea' => 'Creators meet, perform and find collaborators.',
            'event_type' => 'concert', 'format' => 'hybrid', 'ticket_mode' => 'paid',
            'guest_count' => 200, 'budget' => 1_000_000, 'currency' => 'NGN',
            'city' => 'Lagos', 'venue_name' => 'Test Hall', 'venue_address' => '1 Test Street',
            'event_date' => now()->addDays(40)->toDateString(),
            'start_time' => '18:00', 'end_time' => '22:00', 'launch' => '1',
        ])->assertRedirect();

        $plan = EventPlan::sole();
        foreach (['concept', 'venue_brief', 'run_sheet', 'flyer', 'social_kit', 'email_kit', 'checkin_plan', 'analytics_plan', 'launch_checklist', 'budget_split', 'ticket_strategy', 'timeline', 'marketing'] as $key) {
            $this->assertArrayHasKey($key, $plan->plan, $key);
        }
        $this->assertGreaterThan(0, $plan->tasks()->count());
        $this->assertGreaterThan(0, $plan->budgetItems()->count());
        $this->assertGreaterThan(0, $plan->vendors()->count());

        $event = $plan->fresh()->event;
        $this->assertNotNull($event);
        $this->assertSame(Event::STATUS_PUBLISHED, $event->status);
        $this->assertSame('Test Hall', $event->location);
        $this->assertStringContainsString('Creators meet', $event->description);

        $this->actingAs($user)->get(route('planner.show', $plan))->assertOk()
            ->assertSee('Complete event')->assertSee('Run sheet')
            ->assertSee('Social kit')->assertSee('Email kit')
            ->assertSee('Check-in plan')->assertSee('Analytics plan');
    }

    public function test_attendee_launch_goes_to_review_and_free_mode_is_free(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('planner.store'), [
            'title' => 'Community Picnic', 'event_type' => 'community',
            'guest_count' => 50, 'budget' => 100000, 'currency' => 'NGN',
            'ticket_mode' => 'free', 'launch' => '1',
        ])->assertRedirect();

        $event = EventPlan::sole()->event;
        $this->assertSame(Event::STATUS_PENDING_REVIEW, $event->status);
        $this->assertSame(Event::TYPE_FREE, $event->event_type);
        $this->assertSame(0, $event->price_amount);
    }
}
