@extends('layouts.app')
@section('title', 'AI event planner')
@section('content')
<section class="ef-container" data-scroll-section>
    <header class="ef-page-header sr-ai-hero" data-reveal>
        <div class="sr-ai-orbit" aria-hidden="true"></div>
        <div>
            <p class="sr-ai-badge"><b>✦</b> Soirra AI Planner · the special one</p>
            <h1 class="ef-heading-xl">Plan it. Price it. <em>Sell it.</em></h1>
            <p class="ef-lead">Budget, vendors, timeline, ticket pricing and marketing in one plan — then turn it into a live event.</p>
        </div>
        <x-ui.button :href="route('planner.create')">New plan</x-ui.button>
    </header>
    <x-flash />
    @if ($plans->isEmpty())
        <x-empty title="No plans yet" copy="Tell the planner your event, guests and budget. It builds the rest.">
            <x-ui.button :href="route('planner.create')">Create my first plan</x-ui.button>
        </x-empty>
    @else
        <ul class="ef-wallet__list">
            @foreach ($plans as $plan)
                <li class="ef-wallet__item">
                    <div class="ef-wallet__meta">
                        <p class="ef-eyebrow">{{ ucfirst($plan->event_type) }} &middot; {{ $plan->guest_count }} guests</p>
                        <h2 class="ef-heading-md"><a href="{{ route('planner.show', $plan) }}">{{ $plan->title }}</a></h2>
                        <p class="ef-meta">{{ $plan->currency }} {{ number_format($plan->budget_amount / 100, 2) }} budget
                            @if ($plan->event_date) &middot; {{ $plan->event_date->format('j M Y') }} @endif</p>
                    </div>
                    <a class="ef-button ef-button--secondary" href="{{ route('planner.show', $plan) }}">Open plan</a>
                </li>
            @endforeach
        </ul>
        {{ $plans->links() }}
    @endif
</section>
@endsection
