@extends('layouts.app')
@section('title', 'New AI event plan')
@section('content')
<section class="ef-container ef-container--narrow" data-scroll-section>
    <div class="sr-ai-hero" data-reveal>
    <div class="sr-ai-orbit" aria-hidden="true"></div>
    <p class="sr-ai-badge"><b>✦</b> Soirra AI Planner · the special one</p>
    <h1 class="ef-heading-xl">One idea in. <em>A complete event out.</em></h1>
    <p class="ef-lead">Describe the idea once. Soirra builds the complete event: venue brief, budget, vendors, timeline, tickets, flyer, social and email copy, run sheet, check-in and analytics — then one click creates it and starts selling.</p>
    <div class="sr-steps"><span>1 · Describe it</span><span>2 · AI builds everything</span><span>3 · Publish &amp; sell tickets</span></div>
    {{-- Live home pictures only (hero + storytelling), no preview pictures --}}
    <div class="sr-ai-photos" aria-hidden="true">
        <img src="https://images.unsplash.com/photo-1506157786151-b8491531f063?auto=format&amp;fit=crop&amp;w=900&amp;q=80" alt="" loading="lazy">
        <img src="https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&amp;fit=crop&amp;w=900&amp;q=80" alt="" loading="lazy">
    </div>
    </div>
    <ul class="sr-ai-builds" aria-label="What the AI builds for you" data-reveal>
        <li><span>⬢</span>Venue brief</li>
        <li><span>₦</span>Budget &amp; break-even</li>
        <li><span>✦</span>Vendors &amp; timeline</li>
        <li><span>▣</span>Ticket tiers</li>
        <li><span>◎</span>Flyer &amp; social kit</li>
        <li><span>✉</span>Email kit</li>
        <li><span>☑</span>Run sheet</li>
        <li><span>⌖</span>Check-in plan</li>
    </ul>
    <p class="sr-ai-example"><b>Example:</b> “Young Creators Night, 300 guests, ₦2,500,000 budget, Lagos” — that is enough. AI fills the rest, you approve before anything publishes.
        <button class="ef-link" type="button" id="sr-ai-fill-example">Try this example</button></p>
    <p class="ef-meta">Only 3 things are needed: title, guests, budget. Everything else is optional.</p>
    <form class="ef-form sr-ai-form" method="POST" action="{{ route('planner.store') }}" id="sr-ai-form">
        @csrf
        <x-flash />
        <div class="ef-form__grid">
            <div class="ef-field ef-field--wide"><label class="ef-label" for="title">Event title</label>
                <input class="ef-input" id="title" name="title" required maxlength="255" value="{{ old('title') }}">
                @error('title')<p class="ef-field__error">{{ $message }}</p>@enderror</div>
            <div class="ef-field"><label class="ef-label" for="event_type">Event type</label>
                <select class="ef-input" id="event_type" name="event_type" required>
                    @foreach (['wedding','conference','concert','birthday','church','corporate','community'] as $type)
                        <option value="{{ $type }}" @selected(old('event_type') === $type)>{{ ucfirst($type) }}</option>
                    @endforeach
                </select></div>
            <div class="ef-field"><label class="ef-label" for="guest_count">Expected guests</label>
                <input class="ef-input" id="guest_count" name="guest_count" type="number" min="1" required value="{{ old('guest_count', 100) }}"></div>
            <div class="ef-field"><label class="ef-label" for="budget">Total budget</label>
                <input class="ef-input" id="budget" name="budget" type="number" min="0" step="0.01" required value="{{ old('budget') }}"></div>
            <div class="ef-field"><label class="ef-label" for="currency">Currency</label>
                <select class="ef-input" id="currency" name="currency" required>
                    @foreach (['NGN','USD','GBP','EUR','GHS','KES','ZAR'] as $currency)
                        <option value="{{ $currency }}" @selected(old('currency', 'NGN') === $currency)>{{ $currency }}</option>
                    @endforeach
                </select></div>
            <div class="ef-field"><label class="ef-label" for="city">City</label>
                <input class="ef-input" id="city" name="city" maxlength="255" value="{{ old('city') }}"></div>
            <div class="ef-field"><label class="ef-label" for="event_date">Event date</label>
                <input class="ef-input" id="event_date" name="event_date" type="date" value="{{ old('event_date') }}"></div>
            <div class="ef-field ef-field--wide"><label class="ef-label" for="audience">Who is it for?</label>
                <input class="ef-input" id="audience" name="audience" maxlength="255" placeholder="Young professionals, church youth, founders..." value="{{ old('audience') }}"></div>
            <div class="ef-field ef-field--wide"><label class="ef-label" for="idea">Your idea</label>
                <textarea class="ef-input" id="idea" name="idea" rows="3" maxlength="1000" placeholder="A night where young creators meet, learn, perform and find collaborators...">{{ old('idea') }}</textarea></div>
            <div class="ef-field"><label class="ef-label" for="format">Format</label>
                <select class="ef-input" id="format" name="format">
                    @foreach (['in_person' => 'In person', 'online' => 'Online', 'hybrid' => 'Hybrid'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('format', 'in_person') === $value)>{{ $label }}</option>
                    @endforeach
                </select></div>
            <div class="ef-field"><label class="ef-label" for="ticket_mode">Tickets</label>
                <select class="ef-input" id="ticket_mode" name="ticket_mode">
                    <option value="paid" @selected(old('ticket_mode', 'paid') === 'paid')>Paid — price from budget</option>
                    <option value="free" @selected(old('ticket_mode') === 'free')>Free entry</option>
                </select></div>
            <div class="ef-field"><label class="ef-label" for="venue_name">Venue name</label>
                <input class="ef-input" id="venue_name" name="venue_name" maxlength="255" value="{{ old('venue_name') }}"></div>
            <div class="ef-field"><label class="ef-label" for="venue_address">Venue address</label>
                <input class="ef-input" id="venue_address" name="venue_address" maxlength="255" value="{{ old('venue_address') }}"></div>
            <div class="ef-field"><label class="ef-label" for="start_time">Start time</label>
                <input class="ef-input" id="start_time" name="start_time" type="time" value="{{ old('start_time', '18:00') }}"></div>
            <div class="ef-field"><label class="ef-label" for="end_time">End time</label>
                <input class="ef-input" id="end_time" name="end_time" type="time" value="{{ old('end_time') }}"></div>
            <div class="ef-field ef-field--wide"><label class="ef-label" for="goal">Main goal</label>
                <input class="ef-input" id="goal" name="goal" maxlength="500" placeholder="Sell out, raise funds, celebrate, launch..." value="{{ old('goal') }}"></div>
        </div>
        <div class="ef-form__actions">
            <x-ui.button type="submit" name="launch" value="1">Build + create my event</x-ui.button>
            <button class="ef-button ef-button--secondary" type="submit">Build plan only</button>
            <a class="ef-button ef-button--secondary" href="{{ route('planner.index') }}">Cancel</a>
        </div>
    </form>
</section>
<script>
document.getElementById('sr-ai-fill-example')?.addEventListener('click', function () {
    var set = function (id, value) { var el = document.getElementById(id); if (el) el.value = value; };
    set('title', 'Young Creators Night'); set('event_type', 'concert');
    set('guest_count', '300'); set('budget', '2500000'); set('currency', 'NGN');
    set('city', 'Lagos'); set('audience', 'Young creators and founders');
    set('idea', 'A night where young creators meet, learn, perform and find collaborators.');
    document.getElementById('title')?.focus();
});
document.getElementById('sr-ai-form')?.addEventListener('submit', function () {
    this.querySelectorAll('button[type="submit"]').forEach(function (b) {
        b.disabled = true; b.textContent = 'Building your event…';
    });
});
</script>
@endsection
