@extends('layouts.app')
@section('title', 'New AI event plan')
@section('content')
<section class="ef-container ef-container--narrow" data-scroll-section>
    <p class="ef-eyebrow">AI event planner</p>
    <h1 class="ef-heading-xl">Tell Soirra about your event</h1>
    <p class="ef-lead">One minute of answers. A full budget, vendor list, timeline, ticket prices and marketing plan back.</p>
    <form class="ef-form" method="POST" action="{{ route('planner.store') }}">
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
            <div class="ef-field ef-field--wide"><label class="ef-label" for="goal">Main goal</label>
                <input class="ef-input" id="goal" name="goal" maxlength="500" placeholder="Sell out, raise funds, celebrate, launch..." value="{{ old('goal') }}"></div>
        </div>
        <div class="ef-form__actions">
            <x-ui.button type="submit">Build my plan</x-ui.button>
            <a class="ef-button ef-button--secondary" href="{{ route('planner.index') }}">Cancel</a>
        </div>
    </form>
</section>
@endsection
