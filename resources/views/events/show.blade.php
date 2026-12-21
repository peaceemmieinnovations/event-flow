@extends('layouts.app')

@php
    $eventTitle = data_get($event, 'title', 'Untitled event');
    $eventDescription = data_get($event, 'description');
    $eventLocation = data_get($event, 'location');
    $eventDateValue = data_get($event, 'event_date');
    $eventDate = $eventDateValue ? \Illuminate\Support\Carbon::parse($eventDateValue) : null;
    $eventImage = data_get($event, 'image');
    $eventImageUrl = filled($eventImage) && ! \Illuminate\Support\Str::startsWith($eventImage, ['http://', 'https://', '/'])
        ? asset('storage/' . $eventImage)
        : $eventImage;
@endphp

@section('title', $eventTitle)

@section('content')
    <article class="ef-event-detail" data-event-detail data-scroll-section aria-labelledby="event-title">
        <div class="ef-container">
            <a class="ef-event-detail__back ef-link" href="{{ route('events.index') }}" data-event-detail-back>
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" focusable="false">
                    <path d="M19 12H5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"></path>
                    <path d="m11 18-6-6 6-6" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
                <span>Back to all events</span>
            </a>

            <header class="ef-event-detail__hero" data-event-detail-hero>
                <div class="ef-event-detail__visual" data-event-detail-visual>
                    <div class="ef-event-detail__media" data-event-detail-media>
                        <div class="ef-event-detail__media-inner" data-event-detail-media-inner data-parallax="event-detail-media">
                            @if (filled($eventImageUrl))
                                <img
                                    class="ef-event-detail__image"
                                    data-event-detail-image
                                    src="{{ $eventImageUrl }}"
                                    width="1800"
                                    height="1200"
                                    alt="{{ $eventTitle }} event image"
                                    loading="eager"
                                    fetchpriority="high"
                                    decoding="async"
                                >
                            @else
                                <div class="ef-event-detail__media-placeholder" aria-hidden="true">
                                    <span>Soirra</span>
                                    <span>Live culture, closer to you.</span>
                                </div>
                            @endif
                        </div>
                        <div class="ef-event-detail__media-scrim" aria-hidden="true"></div>
                    </div>
                </div>

                <div class="ef-event-detail__hero-content">
                    <p class="ef-eyebrow" data-event-detail-eyebrow>Event details</p>
                    <h1 class="ef-display ef-event-detail__title" id="event-title" data-event-detail-title>{{ $eventTitle }}</h1>

                    @if ($eventDate || filled($eventLocation))
                        <dl class="ef-event-detail__hero-meta" data-event-detail-meta>
                            @if ($eventDate)
                                <div>
                                    <dt>Date and time</dt>
                                    <dd>
                                        <time datetime="{{ $eventDate->toIso8601String() }}">
                                            {{ $eventDate->format('l, F j, Y') }} @if($event->start_time)<span aria-hidden="true">&middot;</span> {{ \Illuminate\Support\Carbon::parse($event->start_time)->format('g:i A') }}@endif
                                        </time>
                                    </dd>
                                </div>
                            @endif

                            @if (filled($eventLocation))
                                <div>
                                    <dt>Location</dt>
                                    <dd>{{ $eventLocation }}</dd>
                                </div>
                            @endif
                            @if (filled($event->address) || filled($event->city))
                                <div><dt>Address</dt><dd>{{ collect([$event->address, $event->city, $event->state, $event->country])->filter()->join(', ') }}</dd></div>
                            @endif
                            @if (filled($event->organizer_name))
                                <div><dt>Organizer</dt><dd>{{ $event->organizer_name }}</dd></div>
                            @endif
                            @if ($event->registration_deadline)
                                <div><dt>Registration deadline</dt><dd>{{ $event->registration_deadline->format('M j, Y g:i A') }}</dd></div>
                            @endif
                            <div><dt>Ticket</dt><dd>{{ $event->priceLabel() }}@if (! $event->isFree()) per person @endif</dd></div>
                            @if ($event->categoryLabel())
                                <div><dt>Category</dt><dd>{{ $event->categoryLabel() }}</dd></div>
                            @endif
                            @if ($event->capacity)
                                <div><dt>Places</dt><dd>{{ $event->spotsRemaining() }} of {{ $event->capacity }} left</dd></div>
                            @endif
                        </dl>
                    @endif

                    <div class="ef-event-detail__actions" data-event-detail-action>
                        <div class="ef-event-detail__booking">
                            @if ($event->registrationIsOpen())
                                <x-ui.button :href="route('registrations.create', $event)">Get tickets · {{ $event->priceLabel() }}</x-ui.button>
                                <p class="ef-meta">Buy for yourself and your guests — everyone gets their own QR ticket.</p>
                            @else
                                <x-ui.button :disabled="true">Registration unavailable</x-ui.button>
                                <p>Registration is closed, unavailable, or this event is full.</p>
                            @endif
                        </div>
                        <a class="ef-link" href="{{ route('events.index') }}">Browse all events</a>
                    </div>
                </div>
            </header>

            <div class="ef-event-detail__content" data-event-detail-content>
                @if (filled($eventDescription))
                    <section class="ef-event-detail__description" data-event-detail-description aria-labelledby="event-description-title">
                        <p class="ef-eyebrow">About this event</p>
                        <h2 class="ef-heading-lg" id="event-description-title">Make time for the moment.</h2>
                        <p>{!! nl2br(e($eventDescription)) !!}</p>
                    </section>
                @endif

                @if ($eventDate || filled($eventLocation))
                    <aside class="ef-event-detail__information" data-event-detail-information aria-labelledby="event-information-title">
                        <p class="ef-eyebrow">At a glance</p>
                        <h2 class="ef-heading-md" id="event-information-title">Event information</h2>

                        <dl>
                            @if ($eventDate)
                                <div>
                                    <dt>Date and time</dt>
                                    <dd>
                                        <time datetime="{{ $eventDate->toIso8601String() }}">
                                            {{ $eventDate->format('M j, Y') }} @if ($event->startTimeLabel()) <span aria-hidden="true">&middot;</span> {{ $event->startTimeLabel() }}@if ($event->endTimeLabel()) – {{ $event->endTimeLabel() }}@endif @endif
                                        </time>
                                    </dd>
                                </div>
                            @endif

                            @if (filled($eventLocation))
                                <div>
                                    <dt>Location</dt>
                                    <dd>{{ $eventLocation }}</dd>
                                </div>
                            @endif
                        </dl>
                    </aside>
                @endif

                @if (filled($relatedEvents) && $relatedEvents->isNotEmpty())
                    <section class="ef-event-detail__related" data-event-detail-related aria-labelledby="event-related-title">
                        <header class="ef-event-detail__related-header">
                            <p class="ef-eyebrow">Keep exploring</p>
                            <h2 class="ef-heading-lg" id="event-related-title">More events for you</h2>
                        </header>

                        <ol class="ef-event-detail__related-grid{{ $relatedEvents->count() === 1 ? ' ef-event-detail__related-grid--single' : ($relatedEvents->count() === 2 ? ' ef-event-detail__related-grid--pair' : '') }}">
                            @foreach ($relatedEvents as $related)
                                <li class="ef-event-detail__related-item">
                                    <x-event-card
                                        :event="$related"
                                        :category="$related->categoryLabel()"
                                        :price="$related->priceLabel()"
                                        data-event-related-card
                                    />
                                </li>
                            @endforeach
                        </ol>

                        <p class="ef-event-detail__related-more">
                            <x-ui.button variant="secondary" :href="route('events.index')">Browse all events</x-ui.button>
                        </p>
                    </section>
                @endif

                <footer class="ef-event-detail__footer" data-event-detail-footer>
                    <a class="ef-link" href="{{ route('events.index') }}">Back to all events</a>
                </footer>
            </div>
        </div>
    </article>
@endsection
