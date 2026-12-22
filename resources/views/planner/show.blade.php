@extends('layouts.app')
@section('title', $plan->title.' · Plan')
@section('content')
@php $p = $plan->plan ?? []; $money = fn ($minor) => $plan->currency.' '.number_format($minor / 100, 2); @endphp
<section class="ef-container" data-scroll-section>
    <header class="ef-page-header">
        <div>
            <p class="ef-eyebrow">AI event plan &middot; {{ $plan->ai_provider === 'template' ? 'Smart plan' : 'Enhanced by '.ucfirst((string) $plan->ai_provider).' AI' }}</p>
            @if ($plan->ai_provider === 'template')
                <p class="ef-meta">{{ empty($p['ai_status']['providers_connected'] ?? []) ? 'Your full plan is ready. AI writing switches on when a free AI key is connected — tap Refresh plan after that.' : 'Your full plan is ready. AI was busy just now, so the smart plan filled in — tap Refresh plan to try AI again.' }}</p>
            @endif
            <h1 class="ef-heading-xl">{{ $plan->title }}</h1>
            <p class="ef-lead">{{ $p['summary'] ?? '' }}</p>
            <p class="ef-meta">{{ ucfirst($plan->event_type) }} &middot; {{ $plan->guest_count }} guests &middot; {{ $money($plan->budget_amount) }} budget
                @if ($plan->event_date) &middot; {{ $plan->event_date->format('l, j F Y') }} @endif
                @if ($plan->city) &middot; {{ $plan->city }} @endif</p>
        </div>
        <div>
            @if ($plan->event)
                <x-ui.button :href="route('events.show', $plan->event)">View event</x-ui.button>
            @else
                <form method="POST" action="{{ route('planner.convert', $plan) }}">@csrf
                    <x-ui.button type="submit">Create complete event in one click</x-ui.button></form>
            @endif
            <form method="POST" action="{{ route('planner.regenerate', $plan) }}">@csrf
                <button class="ef-button ef-button--ghost" type="submit">Refresh plan</button></form>
        </div>
    </header>
    <x-flash />


    <section class="ef-confirmation__panel">
        <h2 class="ef-heading-md">Complete event · {{ $plan->readinessScore() }}% ready</h2>
        <p class="ef-body"><strong>Idea:</strong> {{ $p['concept']['idea'] ?? '' }}</p>
        <p class="ef-body">{{ $p['concept']['promise'] ?? '' }}</p>
        <p class="ef-meta">{{ ucfirst(str_replace('_', ' ', $p['concept']['format'] ?? 'in_person')) }} · {{ $p['venue_brief']['venue'] ?? '' }} · capacity to book {{ $p['venue_brief']['capacity_needed'] ?? $plan->guest_count }}</p>
        <h3 class="ef-heading-sm">Launch checklist</h3>
        <ul class="ef-steps">@foreach ($p['launch_checklist'] ?? [] as $item)<li>{{ $item }}</li>@endforeach</ul>
        <h3 class="ef-heading-sm">Venue must-haves</h3>
        <ul class="ef-steps">@foreach ($p['venue_brief']['must_have'] ?? [] as $item)<li>{{ $item }}</li>@endforeach</ul>
    </section>

    <section class="ef-confirmation__panel">
        <h2 class="ef-heading-md">Ticket pricing</h2>
        <p class="ef-body">Break-even at 70% sell-through: <strong>{{ $money($p['ticket_strategy']['break_even_price'] ?? 0) }}</strong></p>
        <ul class="ef-steps">
            @foreach ($p['ticket_strategy']['tiers'] ?? [] as $tier)
                <li><strong>{{ $tier['name'] }}</strong> — {{ $money($tier['price']) }} ({{ $tier['share'] }})</li>
            @endforeach
        </ul>
        <p class="ef-meta">{{ $p['ticket_strategy']['notes'] ?? '' }}</p>
    </section>

    <section class="ef-confirmation__panel">
        <h2 class="ef-heading-md">Budget</h2>
        <p class="ef-body">Estimated {{ $money($plan->estimatedTotal()) }} &middot; Actual {{ $money($plan->actualTotal()) }} &middot; Budget {{ $money($plan->budget_amount) }}</p>
        <ul class="ef-steps">
            @foreach ($plan->budgetItems as $item)
                <li><strong>{{ $item->category }}</strong> — est. {{ $money($item->estimated_amount) }}
                    @if ($item->actual_amount) &middot; actual {{ $money($item->actual_amount) }} @endif
                    @if ($item->is_paid) &middot; paid @endif</li>
            @endforeach
        </ul>
        <form class="ef-form" method="POST" action="{{ route('planner.budget.add', $plan) }}">
            @csrf
            <div class="ef-form__grid">
                <div class="ef-field"><label class="ef-label">Category</label><input class="ef-input" name="category" required maxlength="100"></div>
                <div class="ef-field"><label class="ef-label">Item</label><input class="ef-input" name="label" required maxlength="255"></div>
                <div class="ef-field"><label class="ef-label">Estimated</label><input class="ef-input" name="estimated" type="number" min="0" step="0.01" required></div>
                <div class="ef-field"><label class="ef-label">Actual</label><input class="ef-input" name="actual" type="number" min="0" step="0.01"></div>
            </div>
            <x-ui.button type="submit">Add budget item</x-ui.button>
        </form>
    </section>

    <section class="ef-confirmation__panel">
        <h2 class="ef-heading-md">Timeline &amp; tasks</h2>
        <ul class="ef-steps">
            @foreach ($plan->tasks as $task)
                <li>
                    <form method="POST" action="{{ route('planner.tasks.toggle', [$plan, $task]) }}" style="display:inline">@csrf
                        <button class="ef-link" type="submit">{{ $task->is_done ? '☑' : '☐' }}</button></form>
                    <strong>{{ ucfirst(str_replace('_', ' ', $task->phase)) }}</strong> — {{ $task->title }}
                    @if ($task->due_date) <span class="ef-meta">due {{ $task->due_date->format('j M Y') }}</span> @endif
                </li>
            @endforeach
        </ul>
        <form class="ef-form" method="POST" action="{{ route('planner.tasks.add', $plan) }}">
            @csrf
            <div class="ef-form__grid">
                <div class="ef-field"><label class="ef-label">Task</label><input class="ef-input" name="title" required maxlength="255"></div>
                <div class="ef-field"><label class="ef-label">Due date</label><input class="ef-input" name="due_date" type="date"></div>
                <div class="ef-field"><label class="ef-label">Owner</label><input class="ef-input" name="owner" maxlength="100"></div>
            </div>
            <x-ui.button type="submit">Add task</x-ui.button>
        </form>
    </section>

    <section class="ef-confirmation__panel">
        <h2 class="ef-heading-md">Vendors</h2>
        <ul class="ef-steps">
            @foreach ($plan->vendors as $vendor)
                <li><strong>{{ $vendor->category }}</strong> — {{ $vendor->name }}
                    <span class="ef-meta">{{ ucfirst($vendor->status) }}
                    @if ($vendor->quote_amount) &middot; {{ $money($vendor->quote_amount) }} @endif
                    @if ($vendor->contact) &middot; {{ $vendor->contact }} @endif</span></li>
            @endforeach
        </ul>
        <form class="ef-form" method="POST" action="{{ route('planner.vendors.add', $plan) }}">
            @csrf
            <div class="ef-form__grid">
                <div class="ef-field"><label class="ef-label">Category</label><input class="ef-input" name="category" required maxlength="100"></div>
                <div class="ef-field"><label class="ef-label">Vendor name</label><input class="ef-input" name="name" required maxlength="255"></div>
                <div class="ef-field"><label class="ef-label">Contact</label><input class="ef-input" name="contact" maxlength="255"></div>
                <div class="ef-field"><label class="ef-label">Quote</label><input class="ef-input" name="quote" type="number" min="0" step="0.01"></div>
                <div class="ef-field"><label class="ef-label">Status</label>
                    <select class="ef-input" name="status">
                        @foreach (\App\Models\PlanVendor::STATUSES as $status)
                            <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                        @endforeach
                    </select></div>
            </div>
            <x-ui.button type="submit">Add vendor</x-ui.button>
        </form>
    </section>

    <section class="ef-confirmation__panel">
        <h2 class="ef-heading-md">Marketing</h2>
        <p class="ef-body"><strong>{{ $p['marketing_copy']['headline'] ?? '' }}</strong></p>
        <p class="ef-body">{{ $p['marketing_copy']['caption'] ?? '' }}</p>
        <ul class="ef-steps">
            @foreach ($p['marketing'] ?? [] as $step)
                <li><strong>{{ $step['when'] }}</strong> — {{ $step['action'] }}</li>
            @endforeach
        </ul>
    </section>


    <section class="ef-confirmation__panel">
        <h2 class="ef-heading-md">Flyer</h2>
        <p class="ef-body"><strong>{{ $p['flyer']['headline'] ?? $plan->title }}</strong></p>
        <p class="ef-body">{{ $p['flyer']['subheadline'] ?? '' }}</p>
        <p class="ef-body">{{ $p['flyer']['details'] ?? '' }}<br>{{ $p['flyer']['call_to_action'] ?? '' }}</p>
        <p class="ef-meta">{{ $p['flyer']['design_brief'] ?? '' }} Sizes: {{ implode(' · ', $p['flyer']['sizes'] ?? []) }}</p>
    </section>

    <section class="ef-confirmation__panel">
        <h2 class="ef-heading-md">Social kit</h2>
        <ul class="ef-steps">@foreach ($p['social_kit'] ?? [] as $post)<li><strong>{{ $post['channel'] }}</strong> — {{ $post['copy'] }}</li>@endforeach</ul>
    </section>

    <section class="ef-confirmation__panel">
        <h2 class="ef-heading-md">Email kit</h2>
        <ul class="ef-steps">@foreach ($p['email_kit'] ?? [] as $mail)<li><strong>{{ $mail['when'] }}:</strong> {{ $mail['subject'] }}<br><span class="ef-meta">{{ $mail['body'] }}</span></li>@endforeach</ul>
    </section>

    <section class="ef-confirmation__panel">
        <h2 class="ef-heading-md">Run sheet</h2>
        <ul class="ef-steps">@foreach ($p['run_sheet'] ?? [] as $row)<li><strong>{{ $row['time'] }}</strong> — {{ $row['item'] }}</li>@endforeach</ul>
    </section>

    <section class="ef-confirmation__panel">
        <h2 class="ef-heading-md">Check-in plan</h2>
        <p class="ef-body">{{ $p['checkin_plan']['lanes'] ?? 1 }} lane(s) · {{ $p['checkin_plan']['staff'] ?? 2 }} door staff</p>
        <ul class="ef-steps">@foreach ($p['checkin_plan']['steps'] ?? [] as $step)<li>{{ $step }}</li>@endforeach</ul>
        @if ($plan->event)
            <p><a class="ef-link" href="{{ route('admin.tickets.checkin', $plan->event) }}">Open check-in</a> · <a class="ef-link" href="{{ route('admin.events.analytics', $plan->event) }}">Open analytics</a></p>
        @endif
    </section>

    <section class="ef-confirmation__panel">
        <h2 class="ef-heading-md">Analytics plan</h2>
        <ul class="ef-steps">@foreach ($p['analytics_plan']['watch'] ?? [] as $item)<li>{{ $item }}</li>@endforeach</ul>
        <p class="ef-meta">{{ implode(' · ', $p['analytics_plan']['targets'] ?? []) }}</p>
        <p class="ef-body">{{ $p['analytics_plan']['post_event_report'] ?? '' }}</p>
    </section>

    <section class="ef-confirmation__panel">
        <h2 class="ef-heading-md">Risks to watch</h2>
        <ul class="ef-steps">
            @foreach ($p['risks'] ?? [] as $risk)<li>{{ $risk }}</li>@endforeach
        </ul>
    </section>
</section>
@endsection
