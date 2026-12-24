<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventPlan;
use App\Models\PlanBudgetItem;
use App\Models\PlanTask;
use App\Models\PlanVendor;
use App\Services\AiEventPlanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlannerController extends Controller
{
    public function __construct(private readonly AiEventPlanner $planner) {}

    public function index(Request $request): View
    {
        return view('planner.index', [
            'plans' => EventPlan::query()
                ->where('user_id', $request->user()->id)
                ->latest()->paginate(12),
        ]);
    }

    public function create(): View
    {
        return view('planner.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'event_type' => ['required', Rule::in(['wedding', 'conference', 'concert', 'birthday', 'church', 'corporate', 'community'])],
            'audience' => ['nullable', 'string', 'max:255'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:1000000'],
            'budget' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'currency' => ['required', Rule::in(['NGN', 'USD', 'GBP', 'EUR', 'GHS', 'KES', 'ZAR'])],
            'city' => ['nullable', 'string', 'max:255'],
            'event_date' => ['nullable', 'date', 'after_or_equal:today'],
            'goal' => ['nullable', 'string', 'max:255'],
            'idea' => ['nullable', 'string', 'max:1000'],
            'format' => ['nullable', Rule::in(['in_person', 'online', 'hybrid'])],
            'venue_name' => ['nullable', 'string', 'max:255'],
            'venue_address' => ['nullable', 'string', 'max:255'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'ticket_mode' => ['nullable', Rule::in(['free', 'paid'])],
            'launch' => ['nullable', 'boolean'],
        ]);

        $plan = EventPlan::create([
            'user_id' => $request->user()->id,
            'title' => $data['title'],
            'event_type' => $data['event_type'],
            'audience' => $data['audience'] ?? null,
            'guest_count' => $data['guest_count'],
            'budget_amount' => (int) round(((float) $data['budget']) * 100),
            'currency' => $data['currency'],
            'city' => $data['city'] ?? null,
            'event_date' => $data['event_date'] ?? null,
            'goal' => $data['goal'] ?? null,
            'idea' => $data['idea'] ?? null,
            'format' => $data['format'] ?? 'in_person',
            'venue_name' => $data['venue_name'] ?? null,
            'venue_address' => $data['venue_address'] ?? null,
            'start_time' => $data['start_time'] ?? null,
            'end_time' => $data['end_time'] ?? null,
            'ticket_mode' => $data['ticket_mode'] ?? 'paid',
        ]);

        $this->planner->generate($plan);

        if ($request->boolean('launch')) {
            return $this->convertToEvent($request, $plan->fresh());
        }

        return to_route('planner.show', $plan)
            ->with('status', 'Your complete event is ready: concept, venue, budget, vendors, timeline, tickets, flyer, social, email, run sheet, check-in and analytics.');
    }

    public function show(Request $request, EventPlan $plan): View
    {
        $this->authorizePlan($request, $plan);
        $plan->load(['tasks', 'budgetItems', 'vendors', 'event']);

        return view('planner.show', ['plan' => $plan]);
    }

    public function regenerate(Request $request, EventPlan $plan): RedirectResponse
    {
        $this->authorizePlan($request, $plan);
        $this->planner->generate($plan);

        return back()->with('status', 'Plan refreshed.');
    }

    public function toggleTask(Request $request, EventPlan $plan, PlanTask $task): RedirectResponse
    {
        $this->authorizePlan($request, $plan);
        abort_unless($task->event_plan_id === $plan->id, 404);
        $task->update(['is_done' => ! $task->is_done]);

        return back();
    }

    public function addTask(Request $request, EventPlan $plan): RedirectResponse
    {
        $this->authorizePlan($request, $plan);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'phase' => ['nullable', 'string', 'max:50'],
            'due_date' => ['nullable', 'date'],
            'owner' => ['nullable', 'string', 'max:100'],
        ]);
        $plan->tasks()->create([...$data, 'sort_order' => $plan->tasks()->count() + 1]);

        return back()->with('status', 'Task added.');
    }

    public function addBudgetItem(Request $request, EventPlan $plan): RedirectResponse
    {
        $this->authorizePlan($request, $plan);
        $data = $request->validate([
            'category' => ['required', 'string', 'max:100'],
            'label' => ['required', 'string', 'max:255'],
            'estimated' => ['required', 'numeric', 'min:0'],
            'actual' => ['nullable', 'numeric', 'min:0'],
            'is_paid' => ['nullable', 'boolean'],
        ]);
        $plan->budgetItems()->create([
            'category' => $data['category'],
            'label' => $data['label'],
            'estimated_amount' => (int) round(((float) $data['estimated']) * 100),
            'actual_amount' => (int) round(((float) ($data['actual'] ?? 0)) * 100),
            'is_paid' => $request->boolean('is_paid'),
        ]);

        return back()->with('status', 'Budget item added.');
    }

    public function addVendor(Request $request, EventPlan $plan): RedirectResponse
    {
        $this->authorizePlan($request, $plan);
        $data = $request->validate([
            'category' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'contact' => ['nullable', 'string', 'max:255'],
            'quote' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(PlanVendor::STATUSES)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $plan->vendors()->create([
            'category' => $data['category'],
            'name' => $data['name'],
            'contact' => $data['contact'] ?? null,
            'quote_amount' => (int) round(((float) ($data['quote'] ?? 0)) * 100),
            'status' => $data['status'],
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('status', 'Vendor added.');
    }

    /**
     * One click: turn the complete plan into a real Soirra event.
     * Trusted organizers/admins publish immediately; other hosts go to
     * review like normal submissions. Ticket pricing is prefilled.
     */
    public function convertToEvent(Request $request, EventPlan $plan): RedirectResponse
    {
        $this->authorizePlan($request, $plan);

        if ($plan->event_id) {
            return back()->with('status', 'This plan already has an event.');
        }

        $breakEven = ($plan->ticket_mode ?? 'paid') === 'free' ? 0 : (int) ($plan->plan['ticket_strategy']['break_even_price'] ?? 0);
        $slug = Str::slug($plan->title) ?: 'event';
        $base = $slug;
        $suffix = 2;
        while (Event::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        $event = Event::create([
            'title' => $plan->title,
            'slug' => $slug,
            'description' => trim(($plan->plan['concept']['idea'] ?? '')."\n\n".($plan->plan['summary'] ?? $plan->title)."\n\n".($plan->plan['flyer']['call_to_action'] ?? '')),
            'location' => $plan->venue_name ?: ($plan->format === 'online' ? 'Online' : ($plan->city ?: 'To be confirmed')),
            'address' => $plan->venue_address,
            'start_time' => $plan->start_time,
            'end_time' => $plan->end_time,
            'city' => $plan->city,
            'event_date' => ($plan->event_date && $plan->event_date->isFuture()) ? $plan->event_date : now()->addDays(30),
            'category' => match ($plan->event_type) { 'concert' => 'music', 'conference', 'corporate' => 'business', 'church', 'community', 'wedding', 'birthday' => 'community', default => 'community' },
            'organizer_name' => $request->user()->name,
            'organizer_email' => $request->user()->email,
            'capacity' => $plan->guest_count,
            'event_type' => $breakEven > 0 ? Event::TYPE_PAID : Event::TYPE_FREE,
            'price_amount' => $breakEven,
            'currency' => $plan->currency,
            'status' => ($breakEven <= 0 || $request->user()->hasAnyRole(['admin'])) ? Event::STATUS_PUBLISHED : Event::STATUS_PENDING_REVIEW,
            'published_at' => ($breakEven <= 0 || $request->user()->hasAnyRole(['admin'])) ? now() : null,
            'user_id' => $request->user()->id,
        ]);

        $plan->update(['event_id' => $event->id]);
        $request->user()->promoteToOrganizer();

        return to_route('planner.show', $plan)
            ->with('status', $event->isPublished() ? 'Your complete event is published — tickets, flyer copy, run sheet and check-in are ready.' : 'Event created from your complete plan and submitted for review.');
    }

    private function authorizePlan(Request $request, EventPlan $plan): void
    {
        abort_unless($plan->user_id === $request->user()->id, 403);
    }
}
