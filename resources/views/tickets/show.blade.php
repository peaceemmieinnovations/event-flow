@extends('layouts.app')
@section('title', 'Your ticket')
@section('content')
    <section class="ef-ticket-page" data-scroll-section>
        <div class="ef-container ef-container--narrow">
            <p class="ef-eyebrow">Soirra ticket</p>
            <h1 class="ef-heading-xl">Your ticket is ready</h1>
            <p class="ef-lead">Present the QR code below at the door, or download your ticket as a PDF or image to keep on your phone.</p>

            @include('tickets.partials.card', ['ticket' => $ticket, 'mode' => 'screen'])

            <div class="ef-ticket-page__actions">
                <x-ui.button :href="route('tickets.download.pdf', $ticket->token)">Download ticket (PDF)</x-ui.button>
                <a class="ef-button ef-button--secondary" href="{{ route('tickets.download.svg', $ticket->token) }}" download>Download image</a>
                <a class="ef-button ef-button--secondary" href="{{ route('tickets.print', $ticket->token) }}">Print ticket</a>
                <a class="ef-button ef-button--secondary" href="{{ route('events.show', $ticket->event) }}">View event</a>
                <a class="ef-button ef-button--ghost" href="{{ route('home') }}">Back to home</a>
            </div>


            @if ($ticket->isValid())
                <section class="ef-confirmation__panel" aria-labelledby="claim-heading">
                    <h2 class="ef-heading-md" id="claim-heading">This ticket is yours, {{ $ticket->attendee_first_name }}</h2>
                    <p class="ef-body">Status: <strong>Valid</strong> &middot; Attendee: {{ $ticket->attendeeName() }} ({{ $ticket->attendeeEmail() }})</p>
                    @auth
                        @if ($ticket->user_id === auth()->id())
                            <p class="ef-meta">Claimed to your account. Find it any time in My tickets.</p>
                        @else
                            <form method="POST" action="{{ route('tickets.claim', $ticket->token) }}">
                                @csrf
                                <x-ui.button type="submit">Claim to my account</x-ui.button>
                            </form>
                        @endif
                    @else
                        <p class="ef-meta"><a class="ef-link" href="{{ route('login') }}">Sign in</a> with {{ $ticket->attendeeEmail() }} to claim this ticket to your account.</p>
                    @endauth

                    <details>
                        <summary>Cannot attend? Transfer this ticket</summary>
                        <form class="ef-form" method="POST" action="{{ route('tickets.transfer', $ticket->token) }}">
                            @csrf
                            <div class="ef-form__grid">
                                <div class="ef-field"><label class="ef-label">New attendee first name</label>
                                    <input class="ef-input" name="first_name" required maxlength="100"></div>
                                <div class="ef-field"><label class="ef-label">New attendee last name</label>
                                    <input class="ef-input" name="last_name" required maxlength="100"></div>
                                <div class="ef-field"><label class="ef-label">New attendee email</label>
                                    <input class="ef-input" name="email" type="email" required maxlength="255">
                                    <p class="ef-field__hint">They get a brand-new ticket and QR code. This link stops working.</p></div>
                                <div class="ef-field"><label class="ef-label">Phone <span class="ef-field__optional">optional</span></label>
                                    <input class="ef-input" name="phone" type="tel" maxlength="40"></div>
                            </div>
                            <x-ui.button type="submit">Transfer ticket</x-ui.button>
                        </form>
                    </details>
                </section>
            @endif

            <p class="ef-meta ef-ticket-page__note">
                Anyone with this link can view this ticket, so treat it like a boarding pass. If you believe it has been shared, ask the organizer to reissue it.
            </p>
        </div>
    </section>
@endsection
