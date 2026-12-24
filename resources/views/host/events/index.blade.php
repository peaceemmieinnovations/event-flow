@extends('layouts.app')
@section('title', 'My events')
@section('content')
<section class="ef-container" data-scroll-section>
    <header class="ef-page-header">
        <div><p class="ef-eyebrow">Host area</p>
            <h1 class="ef-heading-xl">My events</h1>
            <p class="ef-lead">Your host dashboard. Track review status, seats held and tickets issued. Creating an event is free — ticket fee only on paid tickets.</p></div>
        <div>
            <x-ui.button :href="route('host.events.create')">Create event</x-ui.button>
            <a class="ef-button ef-button--secondary" href="{{ route('planner.index') }}">AI planner</a>
            @if (auth()->user()->isStaff())
                <a class="ef-button ef-button--secondary" href="{{ route('admin.dashboard') }}">Organizer workspace</a>
            @endif
        </div>
    </header>
    <x-flash />
    @if ($events->isEmpty())
        <x-empty title="No events yet" copy="Create your first event or let the AI planner build the plan first.">
            <x-ui.button :href="route('host.events.create')">Create event</x-ui.button>
        </x-empty>
    @else
        <ul class="ef-wallet__list">
            @foreach ($events as $event)
                <li class="ef-wallet__item">
                    <div class="ef-wallet__meta">
                        <p class="ef-eyebrow">{{ str_replace('_', ' ', ucfirst($event->status)) }} &middot; {{ $event->event_date->format('D, M j, Y') }}</p>
                        <h2 class="ef-heading-md">{{ $event->title }}</h2>
                        <p class="ef-meta">{{ (int) $event->seats_held }} seat(s) held &middot; {{ $event->tickets_count }} ticket(s) issued
                            @if ($event->capacity) &middot; capacity {{ $event->capacity }} @endif</p>
                    </div>
                    <div class="ef-wallet__actions">
                        @if ($event->isPublished())
                            <a class="ef-button ef-button--secondary" href="{{ route('events.show', $event) }}">View live</a>
                        @endif
                        @if (in_array($event->status, ['draft', 'pending_review', 'published'], true))
                            <a class="ef-button ef-button--ghost" href="{{ route('host.events.edit', $event) }}">Edit</a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
        {{ $events->links() }}
    @endif
</section>
@endsection
