<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HostEventController extends Controller
{
    public function index(Request $request): View
    {
        return view('host.events.index', [
            'events' => $request->user()->hostedEvents()
                ->withSum(['registrations as seats_held' => fn ($q) => $q->whereIn('status', Event::ACTIVE_REGISTRATION_STATUSES)], 'quantity')
                ->withCount('tickets')
                ->latest('event_date')->paginate(12),
        ]);
    }

    public function create(Request $request): View
    {
        return view('host.events.create', [
            'event' => new Event([
                'event_type' => Event::TYPE_FREE,
                'currency' => 'NGN',
                'organizer_name' => $request->user()->name,
                'organizer_email' => $request->user()->email,
            ]),
            'categories' => Event::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validatedData($request);
        $data['user_id'] = $user->id;

        // Creating an event is free for everyone. Free events go live
        // straight away; paid events are reviewed first, and Soirra only
        // earns the ticket service fee on paid tickets.
        $isFree = $data['event_type'] === Event::TYPE_FREE;
        $data['status'] = ($isFree || $user->hasAnyRole([User::ROLE_ADMIN]))
            ? Event::STATUS_PUBLISHED
            : Event::STATUS_PENDING_REVIEW;
        $data['published_at'] = $data['status'] === Event::STATUS_PUBLISHED ? now() : null;

        $event = Event::create($data);
        $user->promoteToOrganizer();

        return to_route('host.events.index')->with('status', $event->isPublished()
            ? 'Your event is live. Creating it was free — share it and start taking registrations.'
            : 'Your paid event has been submitted for review. Creating it was free; Soirra only takes a ticket fee on paid tickets once it is live.');
    }

    public function edit(Request $request, Event $event): View
    {
        abort_unless($event->user_id === $request->user()->id, 403);
        abort_unless(in_array($event->status, [Event::STATUS_DRAFT, Event::STATUS_PENDING_REVIEW, Event::STATUS_PUBLISHED], true), 403);

        return view('host.events.create', [
            'event' => $event,
            'categories' => Event::CATEGORIES,
            'editing' => true,
        ]);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        abort_unless($event->user_id === $request->user()->id, 403);
        abort_unless(in_array($event->status, [Event::STATUS_DRAFT, Event::STATUS_PENDING_REVIEW, Event::STATUS_PUBLISHED], true), 403);

        $data = $this->validatedData($request, $event);
        $isFree = $data['event_type'] === Event::TYPE_FREE;
        $data['status'] = ($isFree || $request->user()->hasAnyRole([User::ROLE_ADMIN]))
            ? Event::STATUS_PUBLISHED
            : Event::STATUS_PENDING_REVIEW;
        $data['published_at'] = $data['status'] === Event::STATUS_PUBLISHED
            ? ($event->published_at ?? now())
            : $event->published_at;

        $event->update($data);
        $request->user()->promoteToOrganizer();

        return to_route('host.events.index')->with('status', $event->fresh()->isPublished()
            ? 'Event updated and live.'
            : 'Event updated. Paid events stay in review until approved.');
    }

    /** @return array<string, mixed> */
    private function validatedData(Request $request, ?Event $existing = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'event_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'location' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'category' => ['required', Rule::in(Event::CATEGORIES)],
            'organizer_name' => ['required', 'string', 'max:255'],
            'organizer_email' => ['required', 'email', 'max:255'],
            'organizer_phone' => ['nullable', 'string', 'max:40'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'event_type' => ['required', Rule::in(Event::TYPES)],
            'price_amount' => ['nullable', 'required_if:event_type,paid', 'numeric', 'min:0.01', 'max:100000000'],
            'currency' => ['required', Rule::in(['NGN', 'USD', 'GBP', 'EUR', 'GHS', 'KES', 'ZAR'])],
            'registration_deadline' => ['nullable', 'date', 'before_or_equal:event_date'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:min_width=400,min_height=250'],
        ]);

        $data['slug'] = $existing?->slug ?: $this->uniqueSlug($data['title']);
        $data['currency'] = strtoupper($data['currency']);

        if ($data['event_type'] === Event::TYPE_FREE) {
            $data['price_amount'] = 0;
        } else {
            $data['price_amount'] = (int) round(((float) $data['price_amount']) * 100);
        }

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('events', 'public');
        }

        return $data;
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'event';
        $slug = $base;
        $suffix = 2;

        while (Event::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
