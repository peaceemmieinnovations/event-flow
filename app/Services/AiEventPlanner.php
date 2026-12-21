<?php

namespace App\Services;

use App\Models\EventPlan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * AI event planner with an honest fallback.
 *
 * The template engine always produces a complete plan (budget split,
 * vendor checklist, timeline, ticket pricing, marketing calendar, risks)
 * with no API key at all. When GEMINI_API_KEY, GROQ_API_KEY or
 * OPENROUTER_API_KEY is configured server-side, the plan summary and
 * marketing copy are enhanced by that provider; any failure falls back
 * to the template and is labelled as such. Keys never reach the browser.
 */
class AiEventPlanner
{
    /** Budget split by category, percent of total. */
    private const BUDGET_SPLIT = [
        'Venue' => 25, 'Food & drink' => 25, 'Production & sound' => 12,
        'Decor & branding' => 8, 'Entertainment' => 10, 'Marketing' => 8,
        'Staff & security' => 7, 'Contingency' => 5,
    ];

    private const VENDORS = [
        'wedding' => ['Venue', 'Catering', 'Photography', 'Videography', 'DJ / band', 'Decor', 'Cake', 'MC', 'Security', 'Transport'],
        'conference' => ['Venue', 'AV & streaming', 'Catering', 'Photography', 'Registration desk', 'Printing & badges', 'MC / moderator', 'Security'],
        'concert' => ['Venue', 'Sound & lighting', 'Stage', 'Artists / DJ', 'Security', 'Ticketing gate staff', 'Photography', 'First aid'],
        'birthday' => ['Venue', 'Catering', 'Cake', 'DJ', 'Decor', 'Photography', 'MC'],
        'church' => ['Venue / hall', 'Sound & media', 'Choir / ministers', 'Ushering', 'Security', 'Photography', 'Refreshments'],
        'corporate' => ['Venue', 'Catering', 'AV', 'Branding & print', 'Photography', 'MC', 'Security', 'Gifts'],
        'community' => ['Venue', 'Sound', 'Catering', 'Photography', 'Security', 'First aid', 'MC'],
    ];

    /**
     * Build (or rebuild) the full plan and its tasks/budget/vendors.
     */
    public function generate(EventPlan $plan): EventPlan
    {
        $template = $this->templatePlan($plan);
        $provider = 'template';
        $enhanced = $this->enhanceWithAi($plan, $template);

        if ($enhanced !== null) {
            $template = array_merge($template, $enhanced);
            $provider = $enhanced['_provider'] ?? 'ai';
            unset($template['_provider']);
        }

        $plan->update(['plan' => $template, 'ai_provider' => $provider, 'status' => 'planned']);
        $this->seedTasks($plan, $template);
        $this->seedBudget($plan);
        $this->seedVendors($plan);

        return $plan->fresh(['tasks', 'budgetItems', 'vendors']);
    }

    /** @return array<string, mixed> */
    public function templatePlan(EventPlan $plan): array
    {
        $guests = max(1, $plan->guest_count);
        $budget = max(0, $plan->budget_amount);
        $perGuest = $guests > 0 ? intdiv($budget, $guests) : 0;

        // Ticket strategy: break-even at 70% sell-through, tiers around it.
        $breakEven = $guests > 0 ? (int) ceil($budget / max(1, (int) round($guests * 0.7))) : 0;

        return [
            'summary' => "A {$plan->event_type} for about {$guests} guests"
                .($plan->city ? " in {$plan->city}" : '')
                .($plan->audience ? ", aimed at {$plan->audience}" : '')
                .'. Budget per guest: '.$this->money($perGuest, $plan->currency).'.',
            'budget_split' => collect(self::BUDGET_SPLIT)->map(fn ($pct, $label) => [
                'category' => $label, 'percent' => $pct,
                'amount' => (int) round($budget * $pct / 100),
            ])->values()->all(),
            'ticket_strategy' => [
                'break_even_price' => $breakEven,
                'tiers' => [
                    ['name' => 'Early bird', 'price' => (int) round($breakEven * 0.8), 'share' => '30% of capacity'],
                    ['name' => 'Regular', 'price' => $breakEven, 'share' => '50% of capacity'],
                    ['name' => 'VIP', 'price' => (int) round($breakEven * 2), 'share' => '20% of capacity'],
                ],
                'notes' => 'All-in pricing (no surprise fees at checkout), group buying for friends, '
                    .'face-value transfer and waitlist when sold out — the DICE playbook, without the 13% fee.',
            ],
            'timeline' => $this->timeline($plan),
            'marketing' => [
                ['when' => '6 weeks out', 'action' => 'Announce: save-the-date post, WhatsApp broadcast list, early-bird tickets open'],
                ['when' => '4 weeks out', 'action' => 'Line-up / speaker reveals, partner and sponsor posts, short video teasers'],
                ['when' => '2 weeks out', 'action' => 'Early bird closes, reminder emails to past attendees, influencer invites'],
                ['when' => '1 week out', 'action' => 'Final tickets push, venue/directions post, FAQ story highlights'],
                ['when' => 'Day before', 'action' => 'Attendee email + WhatsApp: QR ticket reminder, parking, dress code'],
                ['when' => 'Day after', 'action' => 'Thank-you post, photos, feedback survey, early list for next edition'],
            ],
            'risks' => [
                'Vendor no-show: confirm in writing 72h before, keep a backup contact per category.',
                'Low turnout: early-bird deadline + group tickets; break-even is set at 70% sell-through.',
                'Power/rain: generator or covered backup confirmed with venue before paying balance.',
                'Gate chaos: every attendee has their own QR; open check-in 60 minutes early with 2+ scanners.',
            ],
            'marketing_copy' => [
                'headline' => $plan->title.' — tickets are live',
                'caption' => 'Join us'.($plan->city ? " in {$plan->city}" : '').' for '.$plan->title
                    .'. Grab your ticket, bring your people — group tickets available, each guest gets their own QR pass.',
            ],
        ];
    }

    /** @return list<array{phase: string, title: string, offset_days: int}> */
    private function timeline(EventPlan $plan): array
    {
        return [
            ['phase' => 'planning', 'title' => 'Lock date, venue shortlist and budget', 'offset_days' => -42],
            ['phase' => 'planning', 'title' => 'Book venue and key vendors, sign agreements', 'offset_days' => -35],
            ['phase' => 'tickets', 'title' => 'Publish event page, open early-bird tickets', 'offset_days' => -42],
            ['phase' => 'marketing', 'title' => 'Announce publicly, start content calendar', 'offset_days' => -40],
            ['phase' => 'vendors', 'title' => 'Confirm catering, production and decor details', 'offset_days' => -21],
            ['phase' => 'marketing', 'title' => 'Early bird closes, regular tickets push', 'offset_days' => -14],
            ['phase' => 'operations', 'title' => 'Final headcount to vendors, print badges/signage', 'offset_days' => -7],
            ['phase' => 'operations', 'title' => 'Reconfirm every vendor in writing', 'offset_days' => -3],
            ['phase' => 'operations', 'title' => 'Send attendee QR reminder and directions', 'offset_days' => -1],
            ['phase' => 'event_day', 'title' => 'Doors open, check-in team on QR scanning', 'offset_days' => 0],
            ['phase' => 'wrap_up', 'title' => 'Thank-you post, survey, vendor balances and report', 'offset_days' => 1],
        ];
    }

    /** @param array<string, mixed> $template */
    private function seedTasks(EventPlan $plan, array $template): void
    {
        if ($plan->tasks()->exists()) {
            return;
        }

        foreach ($template['timeline'] as $i => $item) {
            $plan->tasks()->create([
                'phase' => $item['phase'],
                'title' => $item['title'],
                'due_date' => $plan->event_date?->copy()->addDays($item['offset_days']),
                'sort_order' => $i,
            ]);
        }
    }

    private function seedBudget(EventPlan $plan): void
    {
        if ($plan->budgetItems()->exists()) {
            return;
        }

        foreach (self::BUDGET_SPLIT as $category => $pct) {
            $plan->budgetItems()->create([
                'category' => $category,
                'label' => $category,
                'estimated_amount' => (int) round($plan->budget_amount * $pct / 100),
            ]);
        }
    }

    private function seedVendors(EventPlan $plan): void
    {
        if ($plan->vendors()->exists()) {
            return;
        }

        foreach (self::VENDORS[$plan->event_type] ?? self::VENDORS['community'] as $category) {
            $plan->vendors()->create(['category' => $category, 'name' => 'To shortlist']);
        }
    }

    /**
     * Optional AI enhancement. Returns null (template stands) when no key
     * is configured or every provider fails.
     *
     * @param  array<string, mixed>  $template
     * @return array<string, mixed>|null
     */
    private function enhanceWithAi(EventPlan $plan, array $template): ?array
    {
        $prompt = 'You are an expert event planner. Improve this plan summary and marketing copy. '
            .'Reply ONLY with JSON: {"summary": "...", "marketing_copy": {"headline": "...", "caption": "..."}}. '
            ."Event: {$plan->title}, type {$plan->event_type}, guests {$plan->guest_count}, "
            ."city {$plan->city}, audience {$plan->audience}, goal {$plan->goal}. "
            .'Current summary: '.$template['summary'];

        foreach ($this->providers() as $name => $call) {
            try {
                $text = $call($prompt);
                if (! $text) {
                    continue;
                }
                $json = json_decode(trim(preg_replace('/^```(?:json)?|```$/m', '', $text)), true);
                if (is_array($json) && ! empty($json['summary'])) {
                    $json['_provider'] = $name;

                    return $json;
                }
            } catch (Throwable $exception) {
                Log::warning('AI planner provider failed, falling back.', [
                    'provider' => $name, 'error' => $exception->getMessage(),
                ]);
            }
        }

        return null;
    }

    /** @return array<string, callable(string): ?string> */
    private function providers(): array
    {
        $providers = [];

        if ($key = config('services.gemini.key')) {
            $providers['gemini'] = fn (string $prompt) => Http::timeout(20)
                ->post('https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key='.$key, [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                ])->json('candidates.0.content.parts.0.text');
        }

        if ($key = config('services.groq.key')) {
            $providers['groq'] = fn (string $prompt) => Http::timeout(20)->withToken($key)
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => 'llama-3.3-70b-versatile',
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                ])->json('choices.0.message.content');
        }

        if ($key = config('services.openrouter.key')) {
            $providers['openrouter'] = fn (string $prompt) => Http::timeout(20)->withToken($key)
                ->post('https://openrouter.ai/api/v1/chat/completions', [
                    'model' => 'meta-llama/llama-3.3-70b-instruct:free',
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                ])->json('choices.0.message.content');
        }

        return $providers;
    }

    private function money(int $minor, string $currency): string
    {
        return $currency.' '.number_format($minor / 100, 2);
    }
}
