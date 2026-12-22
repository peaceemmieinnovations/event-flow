<?php

namespace Tests\Feature;

use App\Models\EventPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiPlannerProvidersTest extends TestCase
{
    use RefreshDatabase;

    private function planPayload(): array
    {
        return [
            'title' => 'Creators Night', 'event_type' => 'concert',
            'guest_count' => 200, 'budget' => 1000000, 'currency' => 'NGN', 'city' => 'Lagos',
        ];
    }

    private function aiJson(string $summary): string
    {
        return json_encode(['summary' => $summary, 'marketing_copy' => ['headline' => 'H', 'caption' => 'C']]);
    }

    public function test_gemini_failure_falls_through_to_groq(): void
    {
        config(['services.gemini.key' => 'test-gemini', 'services.groq.key' => 'test-groq',
            'services.openrouter.key' => null, 'services.lovable.endpoint' => null]);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => 'model retired'], 404),
            'api.groq.com/*' => Http::response(['choices' => [['message' => ['content' => $this->aiJson('Groq summary')]]]]),
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('planner.store'), $this->planPayload())->assertRedirect();

        $plan = EventPlan::sole();
        $this->assertSame('groq', $plan->ai_provider);
        $this->assertSame('Groq summary', $plan->plan['summary']);
        $this->assertSame(['gemini', 'groq'], $plan->plan['ai_status']['providers_connected']);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'gemini-3.5-flash-lite'));
        Http::assertSent(fn ($request) => $request['model'] === 'openai/gpt-oss-120b');
    }

    public function test_all_providers_down_still_builds_full_template_plan(): void
    {
        config(['services.gemini.key' => 'test-gemini', 'services.groq.key' => 'test-groq',
            'services.openrouter.key' => 'test-openrouter', 'services.lovable.endpoint' => null]);
        Http::fake(['*' => Http::response('rate limited', 429)]);

        $this->actingAs(User::factory()->create())
            ->post(route('planner.store'), $this->planPayload())->assertRedirect();

        $plan = EventPlan::sole();
        $this->assertSame('template', $plan->ai_provider);
        $this->assertFalse($plan->plan['ai_status']['enhanced']);
        foreach (['concept', 'budget_split', 'ticket_strategy', 'run_sheet', 'flyer'] as $key) {
            $this->assertArrayHasKey($key, $plan->plan, $key);
        }
    }

    public function test_no_keys_means_template_and_no_http_calls(): void
    {
        config(['services.gemini.key' => null, 'services.groq.key' => null,
            'services.openrouter.key' => null, 'services.lovable.endpoint' => null]);
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->post(route('planner.store'), $this->planPayload())->assertRedirect();

        $this->assertSame('template', EventPlan::sole()->ai_provider);
        Http::assertNothingSent();
    }

    public function test_lovable_fallback_only_when_own_endpoint_configured(): void
    {
        config(['services.gemini.key' => null, 'services.groq.key' => null,
            'services.openrouter.key' => null,
            'services.lovable.endpoint' => 'https://example.supabase.co/functions/v1/soirra-ai',
            'services.lovable.key' => 'shared-secret']);
        Http::fake(['example.supabase.co/*' => Http::response(
            ['choices' => [['message' => ['content' => 'Here you go: '.$this->aiJson('Lovable summary')]]]]
        )]);

        $this->actingAs(User::factory()->create())
            ->post(route('planner.store'), $this->planPayload())->assertRedirect();

        $plan = EventPlan::sole();
        $this->assertSame('lovable', $plan->ai_provider);
        $this->assertSame('Lovable summary', $plan->plan['summary']);
    }

    public function test_ai_check_command_reports_without_keys(): void
    {
        config(['services.gemini.key' => null, 'services.groq.key' => null,
            'services.openrouter.key' => null, 'services.lovable.endpoint' => null]);

        $this->artisan('soirra:ai-check')->assertSuccessful()
            ->expectsOutputToContain('smart-template plan');
    }
}
