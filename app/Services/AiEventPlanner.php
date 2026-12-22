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
 * with no API key at all, so the planner never dead-ends. Free providers
 * are tried in order — Gemini, Groq, OpenRouter, then an optional Lovable
 * endpoint (your own Lovable Cloud function; see docs/AI-PLANNER.md) —
 * and the first good answer enhances the summary and marketing copy.
 * Every failure (no key, retired model, rate limit, bad JSON) falls
 * through to the next provider and finally to the template, labelled
 * honestly in the plan. Keys stay server-side, never in the browser.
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

        $template['ai_status'] = [
            'provider' => $provider,
            'enhanced' => $provider !== 'template',
            'providers_connected' => $this->connectedProviders(),
        ];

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

        return array_merge($this->completePackage($plan, $guests, $budget, $breakEven), [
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
        ]);
    }


    /**
     * The complete event package: everything from idea to doors-open and
     * post-event report, generated even with no AI key.
     *
     * @return array<string, mixed>
     */
    private function completePackage(EventPlan $plan, int $guests, int $budget, int $breakEven): array
    {
        $format = $plan->format ?: 'in_person';
        $venue = $plan->venue_name ?: ($format === 'online' ? 'Online (meeting link on ticket)' : 'Venue to confirm in '.($plan->city ?: 'your city'));
        $date = $plan->event_date?->format('l, j F Y') ?: 'Date to confirm';
        $start = $plan->start_time ? substr((string) $plan->start_time, 0, 5) : '18:00';
        $idea = $plan->idea ?: $plan->goal ?: "A {$plan->event_type} people remember and talk about.";
        $ticketLine = ($plan->ticket_mode ?? 'paid') === 'free' || $breakEven <= 0
            ? 'Free entry — reserve your own QR ticket'
            : 'Tickets from '.$this->money((int) round($breakEven * 0.8), $plan->currency).' · group tickets available';

        return [
            'concept' => [
                'idea' => $idea,
                'promise' => 'One clear promise: guests leave with '.($plan->goal ?: 'a great experience, new connections and photos worth sharing').'.',
                'audience' => $plan->audience ?: 'People who love '.$plan->event_type.' experiences',
                'format' => $format,
                'positioning' => 'Plan it, price it, sell it, scan it — Soirra keeps planning, tickets, check-in and analytics in one workspace.',
            ],
            'venue_brief' => [
                'venue' => $venue,
                'address' => $plan->venue_address,
                'capacity_needed' => (int) ceil($guests * 1.15),
                'must_have' => ['Capacity for '.(int) ceil($guests * 1.15).' with comfortable circulation', 'Reliable power + backup plan', 'Sound/AV tested before doors', 'Clear entry lanes for QR check-in', 'Parking / drop-off and directions guests can follow', 'Rain or overflow backup for outdoor areas'],
                'questions_to_ask' => ['What is included in the hire fee and what costs extra?', 'When can vendors load in and when must we clear out?', 'Who is the on-day venue contact?', 'What happens if power or water fails?'],
            ],
            'run_sheet' => [
                ['time' => '-180 min', 'item' => 'Venue access, vendor load-in, power and sound check'],
                ['time' => '-120 min', 'item' => 'Decor, signage, registration desk and QR scanners ready'],
                ['time' => '-60 min', 'item' => 'Team briefing: roles, run order, emergency contacts'],
                ['time' => '-30 min', 'item' => 'Doors team in place, guest list synced for offline check-in'],
                ['time' => $start, 'item' => 'Doors open — every attendee scanned on their own QR'],
                ['time' => '+30 min', 'item' => 'Welcome / MC opening, house rules and programme start'],
                ['time' => 'Mid-event', 'item' => 'Main programme, sponsor/partner mentions, content capture'],
                ['time' => 'Close', 'item' => 'Thank-you, next-event early list, safe exit and vendor pack-down'],
                ['time' => '+1 day', 'item' => 'Thank-you email/social, survey, analytics and vendor balances'],
            ],
            'flyer' => [
                'headline' => $plan->title,
                'subheadline' => $idea,
                'details' => $date.' · '.$start.' · '.$venue,
                'call_to_action' => $ticketLine,
                'design_brief' => 'Bold title readable at thumbnail size, one hero image, date/venue/ticket line in the bottom third, Soirra QR/link space kept clear. Export square, portrait story and landscape versions.',
                'sizes' => ['1080×1080 feed', '1080×1350 portrait', '1080×1920 story', '1200×628 link share'],
            ],
            'social_kit' => [
                ['channel' => 'Instagram / TikTok', 'copy' => $plan->title.' is coming '.($plan->city ? 'to '.$plan->city.' ' : '').'on '.$date.'. '.$ticketLine.'. Tag who you are bringing — every guest gets their own QR pass.'],
                ['channel' => 'WhatsApp', 'copy' => 'Hello! You are invited to '.$plan->title.' on '.$date.' at '.$venue.'. '.$ticketLine.'. Reply and I will send your ticket link.'],
                ['channel' => 'X / Threads', 'copy' => $plan->title.' · '.$date.' · '.$venue.'. '.$ticketLine.'. See you there.'],
                ['channel' => 'Countdown story', 'copy' => '7 days to '.$plan->title.'. Early tickets close soon — grab yours and bring your people.'],
            ],
            'email_kit' => [
                ['when' => 'Announcement', 'subject' => $plan->title.' — tickets are live', 'body' => 'Hello, '.$idea.' Join us on '.$date.' at '.$venue.'. '.$ticketLine.'.'],
                ['when' => 'Reminder (3 days before)', 'subject' => 'See you at '.$plan->title.' in 3 days', 'body' => 'Your QR ticket is your entry pass — keep it on your phone. Doors open at '.$start.'. Venue: '.$venue.'.'],
                ['when' => 'Day before', 'subject' => 'Tomorrow: '.$plan->title.' — your entry checklist', 'body' => 'Bring your QR ticket, arrive early for smooth check-in, and transfer at face value in Soirra if you can no longer come.'],
                ['when' => 'Thank-you (day after)', 'subject' => 'Thank you for making '.$plan->title.' special', 'body' => 'Thank you for coming. Photos, feedback survey and the early list for the next edition are on the way.'],
            ],
            'checkin_plan' => [
                'lanes' => max(1, (int) ceil($guests / 150)),
                'staff' => max(2, (int) ceil($guests / 100)),
                'steps' => ['Sync the guest list before doors so check-in survives bad internet', 'One QR per attendee — group buyers never share one code', 'Manual name/email search lane for anyone without their phone', 'Transferred tickets scan on the new QR only; old codes are dead', 'Watch live checked-in count against capacity'],
            ],
            'analytics_plan' => [
                'watch' => ['Tickets sold vs capacity and break-even', 'Revenue by tier and sales pace by day', 'Group orders and transfers', 'Checked-in rate and no-shows', 'Budget estimated vs actual and vendor balances'],
                'targets' => ['Break-even at 70% sell-through', 'Check-in rate above 75% of tickets issued', 'Survey response from at least 20% of attendees'],
                'post_event_report' => 'Soirra event analytics: registrations, revenue, attendance rate, fill rate and trends — compare against this plan before the next edition.',
            ],
            'launch_checklist' => [
                'Confirm title, date, start time, venue and capacity',
                'Approve ticket tiers and all-in price',
                'Publish the event page from this plan (one click)',
                'Post the flyer and announcement copy',
                'Send announcement email/WhatsApp to your list',
                'Confirm vendors in writing and lock the run sheet',
                'Sync check-in team and test one QR scan',
                'Send day-before reminder with directions',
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

    /** Provider names with a key/endpoint configured (names only, never keys). */
    public function connectedProviders(): array
    {
        return array_keys($this->providers());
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
            .'Reply ONLY with JSON: {"summary": "...", "marketing_copy": {"headline": "...", "caption": "..."}}. Keep every fact given; invent no venue, sponsor or date. '
            ."Event: {$plan->title}, type {$plan->event_type}, guests {$plan->guest_count}, "
            ."city {$plan->city}, audience {$plan->audience}, goal {$plan->goal}. "
            .'Current summary: '.$template['summary'];

        foreach ($this->providers() as $name => $call) {
            try {
                $text = $call($prompt);
                $json = $text ? $this->decodeJson($text) : null;
                if (is_array($json) && ! empty($json['summary']) && is_string($json['summary'])) {
                    $clean = ['summary' => mb_substr(trim($json['summary']), 0, 600), '_provider' => $name];
                    $copy = $json['marketing_copy'] ?? null;
                    if (is_array($copy) && ! empty($copy['headline']) && ! empty($copy['caption'])) {
                        $clean['marketing_copy'] = [
                            'headline' => mb_substr(trim((string) $copy['headline']), 0, 160),
                            'caption' => mb_substr(trim((string) $copy['caption']), 0, 500),
                        ];
                    }

                    return $clean;
                }
                Log::warning('AI planner provider returned no usable JSON, trying next.', ['provider' => $name]);
            } catch (Throwable $exception) {
                Log::warning('AI planner provider failed, falling back.', [
                    'provider' => $name, 'error' => $exception->getMessage(),
                ]);
            }
        }

        return null;
    }

    /** @return array<string, mixed>|null */
    private function decodeJson(string $text): ?array
    {
        $text = trim(preg_replace('/^```(?:json)?|```$/m', '', $text));
        $json = json_decode($text, true);
        if (is_array($json)) {
            return $json;
        }
        // Some free models wrap JSON in prose; take the outermost object.
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $json = json_decode(substr($text, $start, $end - $start + 1), true);

            return is_array($json) ? $json : null;
        }

        return null;
    }

    /**
     * Free-provider chain. Model names are env-overridable because free
     * models retire often; each provider also tries a second model so one
     * retired name does not kill the AI. Defaults verified working on
     * Peace's SSGIN app, 22 Dec 2026 (Gemini/Groq); OpenRouter uses its
     * free router. Lovable is opt-in only: point LOVABLE_AI_ENDPOINT at
     * your own Lovable Cloud edge function — never paste a project
     * LOVABLE_API_KEY here (it belongs inside that Lovable project).
     *
     * @return array<string, callable(string): ?string>
     */
    private function providers(): array
    {
        $providers = [];

        if ($key = config('services.gemini.key')) {
            $models = array_filter([config('services.gemini.model'), 'gemini-2.5-flash-lite']);
            $providers['gemini'] = function (string $prompt) use ($key, $models) {
                foreach (array_unique($models) as $model) {
                    $response = Http::connectTimeout(3)->timeout(12)->acceptJson()
                        ->withHeaders(['x-goog-api-key' => $key])
                        ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                            'contents' => [['parts' => [['text' => $prompt]]]],
                            'generationConfig' => ['responseMimeType' => 'application/json', 'maxOutputTokens' => 800],
                        ]);
                    if ($response->successful() && ($text = $response->json('candidates.0.content.parts.0.text'))) {
                        return $text;
                    }
                    Log::warning('Gemini model failed.', ['model' => $model, 'status' => $response->status()]);
                }

                return null;
            };
        }

        if ($key = config('services.groq.key')) {
            $providers['groq'] = fn (string $prompt) => $this->openAiChat(
                'https://api.groq.com/openai/v1/chat/completions', $key,
                array_filter([config('services.groq.model'), 'openai/gpt-oss-20b']), $prompt, 'groq'
            );
        }

        if ($key = config('services.openrouter.key')) {
            $providers['openrouter'] = fn (string $prompt) => $this->openAiChat(
                'https://openrouter.ai/api/v1/chat/completions', $key,
                array_filter([config('services.openrouter.model'), 'meta-llama/llama-3.3-70b-instruct:free']), $prompt, 'openrouter',
                ['HTTP-Referer' => config('app.url'), 'X-Title' => 'Soirra AI Planner']
            );
        }

        if (($endpoint = config('services.lovable.endpoint')) && ($key = config('services.lovable.key'))) {
            $providers['lovable'] = fn (string $prompt) => $this->openAiChat(
                $endpoint, $key, [config('services.lovable.model')], $prompt, 'lovable'
            );
        }

        return $providers;
    }

    /**
     * One OpenAI-compatible chat call, trying each model in turn.
     *
     * @param  list<string>  $models
     * @param  array<string, string>  $headers
     */
    private function openAiChat(string $url, string $key, array $models, string $prompt, string $provider, array $headers = []): ?string
    {
        foreach (array_unique($models) as $model) {
            $response = Http::connectTimeout(3)->timeout(15)->acceptJson()->withToken($key)->withHeaders($headers)
                ->post($url, [
                    'model' => $model,
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                    'max_tokens' => 800,
                    'temperature' => 0.7,
                ]);
            if ($response->successful() && ($text = $response->json('choices.0.message.content'))) {
                return $text;
            }
            Log::warning('AI provider model failed.', [
                'provider' => $provider, 'model' => $model, 'status' => $response->status(),
            ]);
        }

        return null;
    }

    private function money(int $minor, string $currency): string
    {
        return $currency.' '.number_format($minor / 100, 2);
    }
}
