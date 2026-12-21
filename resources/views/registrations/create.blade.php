@extends('layouts.app')
@section('title', 'Register for '.$event->title)
@section('content')
    <section class="ef-register" data-scroll-section>
        <div class="ef-container ef-register__grid">
            <aside class="ef-register__summary">
                <p class="ef-eyebrow">Checkout · Secure</p>
                <div class="sr-steps"><span>1 · Your details</span><span>2 · Guests &amp; tables</span><span>3 · Pay &amp; get QR</span></div>
                <h1 class="ef-heading-xl">{{ $event->title }}</h1>
                <p class="ef-lead">{{ $event->event_date->format('l, j F Y') }}</p>

                <dl class="ef-register__facts">
                    <div>
                        <dt>Time</dt>
                        <dd>
                            @if ($event->startTimeLabel())
                                {{ $event->startTimeLabel() }}@if ($event->endTimeLabel()) &ndash; {{ $event->endTimeLabel() }} @endif
                            @else
                                To be confirmed
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>Venue</dt>
                        <dd>{{ $event->addressLine() ?? $event->location }}</dd>
                    </div>
                    <div>
                        <dt>Ticket</dt>
                        <dd>{{ $event->priceLabel() }}</dd>
                    </div>
                    @if ($spotsRemaining !== null)
                        <div>
                            <dt>Places left</dt>
                            <dd>{{ $spotsRemaining }}</dd>
                        </div>
                    @endif
                </dl>

                @if (! $event->isFree())
                    <p class="ef-register__note">
                        You will be taken to our payment partner to complete the purchase. Your ticket is issued only after
                        the payment is verified on our servers.
                    </p>
                @endif

                <a class="ef-link" href="{{ route('events.show', $event) }}">&larr; Back to event</a>
            </aside>

            <form class="ef-form ef-form--narrow" method="POST" action="{{ route('registrations.store', $event) }}" novalidate>
                @csrf

                <x-flash />

                <div class="ef-form__grid">
                    <div class="ef-field">
                        <label class="ef-label" for="first_name">First name</label>
                        <input class="ef-input" id="first_name" name="first_name" type="text" required maxlength="100" autocomplete="given-name" value="{{ old('first_name', auth()->user()?->name ? explode(' ', auth()->user()->name)[0] : '') }}">
                        @error('first_name')<p class="ef-field__error">{{ $message }}</p>@enderror
                    </div>

                    <div class="ef-field">
                        <label class="ef-label" for="last_name">Last name</label>
                        <input class="ef-input" id="last_name" name="last_name" type="text" required maxlength="100" autocomplete="family-name" value="{{ old('last_name') }}">
                        @error('last_name')<p class="ef-field__error">{{ $message }}</p>@enderror
                    </div>

                    <div class="ef-field">
                        <label class="ef-label" for="email">Email</label>
                        <input class="ef-input" id="email" name="email" type="email" required maxlength="255" autocomplete="email" value="{{ old('email', auth()->user()?->email) }}">
                        <p class="ef-field__hint">Your confirmation and ticket go here.</p>
                        @error('email')<p class="ef-field__error">{{ $message }}</p>@enderror
                    </div>

                    <div class="ef-field">
                        <label class="ef-label" for="phone">Phone</label>
                        <input class="ef-input" id="phone" name="phone" type="tel" required maxlength="40" autocomplete="tel" value="{{ old('phone') }}">
                        <p class="ef-field__hint">Used only for urgent updates on the day.</p>
                        @error('phone')<p class="ef-field__error">{{ $message }}</p>@enderror
                    </div>


                    <div class="ef-field ef-field--wide">
                        <label class="ef-label">
                            <input type="checkbox" name="buyer_attending" value="1" checked>
                            I am attending too
                        </label>
                        <p class="ef-field__hint">Untick if you are only buying for others. Every attendee gets their own ticket and QR code by email.</p>
                    </div>

                    <div class="ef-field ef-field--wide" id="guest-list">
                        <p class="ef-label">Buying for others?</p>
                        <div id="guest-rows"></div>
                        <button type="button" class="ef-button ef-button--secondary" id="add-guest">+ Add a guest</button>
                        @error('attendees')<p class="ef-field__error">{{ $message }}</p>@enderror
                    </div>
                    <template id="guest-template">
                        <div class="ef-form__grid guest-row" style="margin-bottom:1rem">
                            <div class="ef-field"><label class="ef-label">Guest first name</label>
                                <input class="ef-input" type="text" maxlength="100" data-field="first_name" required></div>
                            <div class="ef-field"><label class="ef-label">Guest last name</label>
                                <input class="ef-input" type="text" maxlength="100" data-field="last_name" required></div>
                            <div class="ef-field"><label class="ef-label">Guest email</label>
                                <input class="ef-input" type="email" maxlength="255" data-field="email" required>
                                <p class="ef-field__hint">Their own ticket goes here.</p></div>
                            <div class="ef-field"><label class="ef-label">Guest phone <span class="ef-field__optional">optional</span></label>
                                <input class="ef-input" type="tel" maxlength="40" data-field="phone"></div>
                            <button type="button" class="ef-link remove-guest">Remove guest</button>
                        </div>
                    </template>
                    <script>
                    (function(){var rows=document.getElementById('guest-rows'),tpl=document.getElementById('guest-template'),i=0;
                    document.getElementById('add-guest').addEventListener('click',function(){
                      var node=tpl.content.cloneNode(true),idx=i++;
                      node.querySelectorAll('[data-field]').forEach(function(el){el.name='attendees['+idx+']['+el.dataset.field+']';});
                      node.querySelector('.remove-guest').addEventListener('click',function(e){e.target.closest('.guest-row').remove();});
                      rows.appendChild(node);});})();
                    </script>

                    <div class="ef-field ef-field--wide">
                        <label class="ef-label" for="organization">Organization <span class="ef-field__optional">optional</span></label>
                        <input class="ef-input" id="organization" name="organization" type="text" maxlength="255" autocomplete="organization" value="{{ old('organization') }}">
                        @error('organization')<p class="ef-field__error">{{ $message }}</p>@enderror
                    </div>

                    <div class="ef-field ef-field--wide">
                        <label class="ef-label" for="notes">Anything we should know? <span class="ef-field__optional">optional</span></label>
                        <textarea class="ef-textarea" id="notes" name="notes" rows="5" maxlength="2000" placeholder="Access needs, dietary requirements, or questions for the organizer.">{{ old('notes') }}</textarea>
                        @error('notes')<p class="ef-field__error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="ef-form__actions">
                    <x-ui.button type="submit">
                        {{ $event->isFree() ? 'Complete registration' : 'Continue to payment · '.$event->priceLabel() }}
                    </x-ui.button>
                    <a class="ef-button ef-button--secondary" href="{{ route('events.show', $event) }}">Cancel</a>
                </div>

                <p class="ef-meta">
                    By registering you agree to receive transactional emails about this event. One ticket per attendee email. Buy for yourself, your guests, or both.
                </p>
            </form>
        </div>
    </section>
@endsection
