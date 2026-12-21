@extends('layouts.app')
@section('title', 'Register for '.$event->title)
@section('content')
    @php
        $tiers = $tiers ?? collect();
        $questions = $questions ?? collect();
        $upsells = $upsells ?? collect();
        $seatMap = $seatMap ?? [];
        $selectedSeatIds = $selectedSeatIds ?? [];
        $oldUpsells = collect(old('upsells', []))->keyBy(fn ($row) => (int) ($row['id'] ?? 0));
        $oldAnswers = old('answers', []);
        $oldGuests = old('attendees', []);
        $buyerAttending = old('buyer_attending', '1') == '1';
    @endphp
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
                        <dd id="summary-ticket-label">{{ $tiers->isNotEmpty() ? 'Choose a ticket type' : $event->priceLabel() }}</dd>
                    </div>
                    @if ($spotsRemaining !== null)
                        <div>
                            <dt>Places left</dt>
                            <dd>{{ $spotsRemaining }}</dd>
                        </div>
                    @endif
                </dl>

                <div class="ef-checkout-summary" aria-live="polite">
                    <h2>Order summary</h2>
                    <dl>
                        <div><dt id="summary-tickets-label">Tickets × 1</dt><dd id="summary-tickets">—</dd></div>
                        <div id="summary-extras-row" hidden><dt>Extras</dt><dd id="summary-extras">—</dd></div>
                        <div id="summary-seats-row" hidden><dt>Seats</dt><dd id="summary-seats">—</dd></div>
                        <div class="ef-checkout-summary__total"><dt>Total</dt><dd id="summary-total">—</dd></div>
                    </dl>
                    <p class="ef-field__hint" id="summary-promo-note" hidden>Promo code will be checked and applied before payment.</p>
                </div>

                @if (! $event->isFree() || $tiers->contains(fn ($tier) => $tier->price_amount > 0))
                    <p class="ef-register__note">
                        You will be taken to our payment partner to complete the purchase. Your ticket is issued only after
                        the payment is verified on our servers.
                    </p>
                @endif

                <a class="ef-link" href="{{ route('events.show', $event) }}">&larr; Back to event</a>
            </aside>

            <form class="ef-form ef-form--narrow" id="checkout-form" method="POST" action="{{ route('registrations.store', $event) }}"
                  data-event-price="{{ (int) ($event->price_amount ?? 0) }}"
                  data-event-currency="{{ $event->currency ?: 'NGN' }}"
                  data-event-id="{{ $event->id }}">
                @csrf
                <input type="hidden" name="affiliate_code" value="{{ $affiliateCode ?? '' }}">
                <input type="hidden" name="hold_token" id="hold-token" value="{{ old('hold_token') }}">

                <x-flash />
                @error('email')<p class="ef-field__error" role="alert">{{ $message }}</p>@enderror

                @if ($tiers->isNotEmpty())
                    <fieldset class="ef-checkout-section">
                        <legend>1. Choose your ticket</legend>
                        <div class="ef-choice-grid">
                            @foreach ($tiers as $tier)
                                @php
                                    $remaining = $tier->remaining();
                                    $onSale = $tier->onSale();
                                    $checked = (int) old('ticket_tier_id', $tiers->first(fn ($t) => $t->onSale())?->id) === $tier->id;
                                @endphp
                                <label class="ef-choice-card {{ $onSale ? '' : 'is-disabled' }}">
                                    <input type="radio" name="ticket_tier_id" value="{{ $tier->id }}"
                                           data-price="{{ (int) $tier->price_amount }}"
                                           data-currency="{{ $tier->currency ?: ($event->currency ?: 'NGN') }}"
                                           data-name="{{ $tier->name }}"
                                           @checked($checked) @disabled(! $onSale) required>
                                    <span class="ef-choice-card__body">
                                        <span class="ef-choice-card__title">{{ $tier->name }}</span>
                                        <span class="ef-choice-card__price">{{ $tier->price_amount > 0 ? \App\Support\Money::format($tier->price_amount, $tier->currency ?: ($event->currency ?: 'NGN')) : 'Free' }}</span>
                                        <span class="ef-field__hint">
                                            @if (! $onSale)
                                                {{ $remaining === 0 ? 'Sold out' : 'Not on sale now' }}
                                            @elseif ($remaining !== null)
                                                {{ $remaining }} left
                                            @else
                                                Available
                                            @endif
                                            @if ($tier->sales_end_at && $onSale) · sales end {{ $tier->sales_end_at->format('j M Y') }} @endif
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('ticket_tier_id')<p class="ef-field__error">{{ $message }}</p>@enderror
                    </fieldset>
                @endif

                <fieldset class="ef-checkout-section">
                    <legend>{{ $tiers->isNotEmpty() ? '2' : '1' }}. Who is coming?</legend>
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
                        </div>

                        <div class="ef-field">
                            <label class="ef-label" for="phone">Phone <span class="ef-field__optional">optional</span></label>
                            <input class="ef-input" id="phone" name="phone" type="tel" maxlength="40" autocomplete="tel" value="{{ old('phone') }}">
                            <p class="ef-field__hint">Optional — used only for urgent updates on the day.</p>
                            @error('phone')<p class="ef-field__error">{{ $message }}</p>@enderror
                        </div>

                        <div class="ef-field ef-field--wide">
                            <label class="ef-label">
                                <input type="hidden" name="buyer_attending" value="0">
                                <input type="checkbox" name="buyer_attending" id="buyer-attending" value="1" @checked($buyerAttending)>
                                I am attending too
                            </label>
                            <p class="ef-field__hint">Untick if you are only buying for others. Every attendee gets their own ticket and QR code by email.</p>
                        </div>

                        <div class="ef-field ef-field--wide" id="guest-list">
                            <p class="ef-label">Buying for others?</p>
                            <div id="guest-rows">
                                @foreach ($oldGuests as $index => $guest)
                                    <div class="ef-form__grid guest-row" style="margin-bottom:1rem">
                                        <div class="ef-field"><label class="ef-label">Guest first name</label>
                                            <input class="ef-input" type="text" maxlength="100" required name="attendees[{{ $index }}][first_name]" value="{{ $guest['first_name'] ?? '' }}"></div>
                                        <div class="ef-field"><label class="ef-label">Guest last name</label>
                                            <input class="ef-input" type="text" maxlength="100" required name="attendees[{{ $index }}][last_name]" value="{{ $guest['last_name'] ?? '' }}"></div>
                                        <div class="ef-field"><label class="ef-label">Guest email</label>
                                            <input class="ef-input" type="email" maxlength="255" required name="attendees[{{ $index }}][email]" value="{{ $guest['email'] ?? '' }}">
                                            <p class="ef-field__hint">Their own ticket goes here.</p></div>
                                        <div class="ef-field"><label class="ef-label">Guest phone <span class="ef-field__optional">optional</span></label>
                                            <input class="ef-input" type="tel" maxlength="40" name="attendees[{{ $index }}][phone]" value="{{ $guest['phone'] ?? '' }}"></div>
                                        <button type="button" class="ef-link remove-guest">Remove guest</button>
                                    </div>
                                @endforeach
                            </div>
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
                    </div>
                </fieldset>

                @if (! empty($seatMap))
                    <fieldset class="ef-checkout-section" id="seat-section">
                        <legend>Pick your table &amp; seats</legend>
                        <p class="ef-field__hint">Pick one seat per person. A whole table can be booked for your group — each guest still gets their own QR ticket.
                            <a class="ef-link" href="{{ route('events.seats', $event) }}">Open the full seat map</a></p>
                        <p class="ef-seat-legend"><span class="ef-seat-dot is-available"></span> Available
                            <span class="ef-seat-dot is-reserved"></span> Reserved
                            <span class="ef-seat-dot is-sold"></span> Sold</p>
                        <p id="seat-status" aria-live="polite">No seats picked yet.</p>
                        <div class="ef-seat-grid">
                            @foreach ($seatMap as $table)
                                <article class="ef-seat-table">
                                    <h3>{{ $table['name'] }}</h3>
                                    @if (! empty($table['price_amount']))
                                        <p class="ef-field__hint">{{ \App\Support\Money::format($table['price_amount'], $event->currency ?: 'NGN') }} table</p>
                                    @endif
                                    <div class="ef-seat-table__seats">
                                        @foreach ($table['seats'] as $seat)
                                            @php $picked = in_array($seat['id'], $selectedSeatIds, true); @endphp
                                            <label class="ef-seat is-{{ $seat['status'] }}">
                                                <input type="checkbox" name="seat_ids[]" value="{{ $seat['id'] }}"
                                                       data-seat-label="{{ $seat['label'] }}"
                                                       @checked($picked)
                                                       @disabled($seat['status'] !== 'available' && ! $picked)>
                                                <span>{{ $seat['label'] }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </article>
                            @endforeach
                        </div>
                        <button type="button" class="ef-button ef-button--secondary" id="hold-seats">Hold my seats for 10 minutes</button>
                        @error('seat_ids')<p class="ef-field__error">{{ $message }}</p>@enderror
                    </fieldset>
                @endif

                @if ($questions->isNotEmpty())
                    <fieldset class="ef-checkout-section">
                        <legend>Organizer questions</legend>
                        <div class="ef-form__grid">
                            @foreach ($questions as $question)
                                <div class="ef-field {{ $question->type === 'checkbox' ? 'ef-field--wide' : '' }}">
                                    @if ($question->type === 'checkbox')
                                        <label class="ef-label">
                                            <input type="hidden" name="answers[{{ $question->id }}]" value="0">
                                            <input type="checkbox" name="answers[{{ $question->id }}]" value="1"
                                                   @checked(filter_var($oldAnswers[$question->id] ?? false, FILTER_VALIDATE_BOOLEAN))
                                                   @required($question->required)>
                                            {{ $question->label }}@if ($question->required) * @endif
                                        </label>
                                    @elseif ($question->type === 'select' && is_array($question->options) && $question->options !== [])
                                        <label class="ef-label" for="answer-{{ $question->id }}">{{ $question->label }}@if ($question->required) * @endif</label>
                                        <select class="ef-input" id="answer-{{ $question->id }}" name="answers[{{ $question->id }}]" @required($question->required)>
                                            <option value="">Choose one</option>
                                            @foreach ($question->options as $option)
                                                <option value="{{ $option }}" @selected((string) ($oldAnswers[$question->id] ?? '') === (string) $option)>{{ $option }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <label class="ef-label" for="answer-{{ $question->id }}">{{ $question->label }}@if ($question->required) * @endif</label>
                                        <input class="ef-input" id="answer-{{ $question->id }}" name="answers[{{ $question->id }}]" type="text"
                                               maxlength="1000" value="{{ $oldAnswers[$question->id] ?? '' }}" @required($question->required)>
                                    @endif
                                    @error('answers.'.$question->id)<p class="ef-field__error">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                @if ($upsells->isNotEmpty())
                    <fieldset class="ef-checkout-section">
                        <legend>Add extras <span class="ef-field__optional">optional</span></legend>
                        <div class="ef-choice-grid">
                            @foreach ($upsells as $index => $upsell)
                                @php
                                    $remaining = $upsell->inventory === null ? null : max(0, $upsell->inventory - $upsell->sold_count);
                                    $max = $remaining === null ? 20 : min(20, $remaining);
                                    $oldQty = (int) ($oldUpsells[$upsell->id]['quantity'] ?? 0);
                                @endphp
                                <div class="ef-choice-card {{ $max === 0 ? 'is-disabled' : '' }}">
                                    <input type="hidden" name="upsells[{{ $index }}][id]" value="{{ $upsell->id }}">
                                    <span class="ef-choice-card__body">
                                        <span class="ef-choice-card__title">{{ $upsell->name }}</span>
                                        @if ($upsell->description)<span class="ef-field__hint">{{ $upsell->description }}</span>@endif
                                        <span class="ef-choice-card__price">{{ $upsell->price_amount > 0 ? \App\Support\Money::format($upsell->price_amount, $event->currency ?: 'NGN') : 'Free' }}</span>
                                        <span class="ef-field__hint">{{ $max === 0 ? 'Sold out' : ($remaining !== null ? $remaining.' left' : 'Available') }}</span>
                                        <label class="ef-label" for="upsell-qty-{{ $upsell->id }}">Quantity</label>
                                        <input class="ef-input ef-upsell-qty" id="upsell-qty-{{ $upsell->id }}"
                                               name="upsells[{{ $index }}][quantity]" type="number" min="0" max="{{ $max }}" step="1"
                                               value="{{ min($oldQty, $max) }}" data-price="{{ (int) $upsell->price_amount }}" @disabled($max === 0)>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                        @error('upsells')<p class="ef-field__error">{{ $message }}</p>@enderror
                    </fieldset>
                @endif

                <fieldset class="ef-checkout-section">
                    <legend>Promo &amp; notes</legend>
                    <div class="ef-form__grid">
                        <div class="ef-field">
                            <label class="ef-label" for="promo_code">Promo code <span class="ef-field__optional">optional</span></label>
                            <input class="ef-input" id="promo_code" name="promo_code" type="text" maxlength="40"
                                   autocomplete="off" autocapitalize="characters" value="{{ old('promo_code') }}" placeholder="e.g. EARLYBIRD">
                            @error('promo_code')<p class="ef-field__error">{{ $message }}</p>@enderror
                        </div>

                        <div class="ef-field">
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
                </fieldset>

                <div class="ef-form__actions">
                    <x-ui.button type="submit">
                        <span id="submit-label">{{ $event->isFree() && $tiers->isEmpty() ? 'Complete registration' : 'Continue' }}</span>
                    </x-ui.button>
                    <a class="ef-button ef-button--secondary" href="{{ route('events.show', $event) }}">Cancel</a>
                </div>

                <p class="ef-meta">
                    By registering you agree to receive transactional emails about this event. One ticket per attendee email. Buy for yourself, your guests, or both.
                </p>
            </form>
        </div>
    </section>

    <script>
    (function () {
        var form = document.getElementById('checkout-form');
        if (!form) return;
        var rows = document.getElementById('guest-rows');
        var tpl = document.getElementById('guest-template');
        var nextIndex = rows.querySelectorAll('.guest-row').length;
        var holdToken = document.getElementById('hold-token');
        var seatStatus = document.getElementById('seat-status');

        function attendeeCount() {
            return (document.getElementById('buyer-attending').checked ? 1 : 0)
                + rows.querySelectorAll('.guest-row').length;
        }
        function pickedSeats() {
            return Array.prototype.slice.call(form.querySelectorAll('input[name="seat_ids[]"]:checked'));
        }
        function money(minor, currency) {
            if (!minor) return 'Free';
            try {
                return new Intl.NumberFormat(undefined, { style: 'currency', currency: currency }).format(minor / 100);
            } catch (e) {
                return currency + ' ' + (minor / 100).toLocaleString();
            }
        }
        function update() {
            var count = attendeeCount();
            var tier = form.querySelector('input[name="ticket_tier_id"]:checked');
            var unit = tier ? +tier.dataset.price : +form.dataset.eventPrice;
            var currency = tier ? tier.dataset.currency : form.dataset.eventCurrency;
            var tickets = unit * Math.max(count, 0);
            var extras = 0;
            form.querySelectorAll('.ef-upsell-qty').forEach(function (input) {
                extras += (+input.dataset.price || 0) * Math.max(0, +input.value || 0);
            });
            var total = tickets + extras;
            document.getElementById('summary-tickets-label').textContent =
                (tier ? tier.dataset.name : 'Tickets') + ' × ' + count;
            document.getElementById('summary-tickets').textContent = money(tickets, currency);
            document.getElementById('summary-extras-row').hidden = extras === 0;
            document.getElementById('summary-extras').textContent = money(extras, currency);
            document.getElementById('summary-total').textContent = money(total, currency);
            document.getElementById('summary-ticket-label').textContent =
                tier ? tier.dataset.name + ' · ' + money(unit, currency) : money(unit, currency);
            document.getElementById('summary-promo-note').hidden =
                !document.getElementById('promo_code').value.trim();
            document.getElementById('submit-label').textContent = total > 0
                ? 'Continue to payment · ' + money(total, currency)
                : 'Complete registration';

            var seats = pickedSeats();
            document.getElementById('summary-seats-row').hidden = seats.length === 0;
            document.getElementById('summary-seats').textContent =
                seats.map(function (s) { return s.dataset.seatLabel; }).join(', ');
            if (seatStatus) {
                seatStatus.textContent = seats.length === 0
                    ? 'No seats picked yet — pick ' + count + ' (one per person).'
                    : 'Picked ' + seats.length + ' of ' + count + ' seat(s): '
                        + seats.map(function (s) { return s.dataset.seatLabel; }).join(', ')
                        + (seats.length === count ? ' ✓' : ' — pick ' + Math.abs(count - seats.length) + (seats.length < count ? ' more.' : ' fewer.'));
            }
        }
        function bindRemove(scope) {
            scope.querySelectorAll('.remove-guest').forEach(function (button) {
                button.onclick = function () { button.closest('.guest-row').remove(); update(); };
            });
        }
        bindRemove(rows);
        document.getElementById('add-guest').addEventListener('click', function () {
            if (rows.querySelectorAll('.guest-row').length >= 20) return;
            var node = tpl.content.cloneNode(true);
            var idx = nextIndex++;
            node.querySelectorAll('[data-field]').forEach(function (el) {
                el.name = 'attendees[' + idx + '][' + el.dataset.field + ']';
            });
            rows.appendChild(node);
            bindRemove(rows);
            update();
        });

        form.addEventListener('change', function (event) {
            if (event.target.name === 'seat_ids[]') {
                if (event.target.checked && pickedSeats().length > attendeeCount()) {
                    event.target.checked = false;
                    if (seatStatus) seatStatus.textContent = 'That is more seats than people — add a guest first, or untick a seat.';
                    return;
                }
                holdToken.value = '';
            }
            update();
        });
        form.addEventListener('input', update);

        // Seats held on the seat-map page arrive via sessionStorage.
        try {
            var held = JSON.parse(sessionStorage.getItem('soirra-seats-' + form.dataset.eventId) || 'null');
            if (held && held.seat_ids && !pickedSeats().length) {
                held.seat_ids.forEach(function (id) {
                    var box = form.querySelector('input[name="seat_ids[]"][value="' + id + '"]');
                    if (box) { box.disabled = false; box.checked = true; }
                });
                if (held.hold_token && !holdToken.value) holdToken.value = held.hold_token;
            }
        } catch (e) { /* private mode etc. — seats can still be picked here */ }

        var holdButton = document.getElementById('hold-seats');
        if (holdButton) {
            holdButton.addEventListener('click', function () {
                var seats = pickedSeats();
                if (!seats.length) { seatStatus.textContent = 'Pick at least one seat first.'; return; }
                holdButton.disabled = true;
                fetch('{{ route('events.seats.hold', $event) }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ seat_ids: seats.map(function (s) { return +s.value; }) })
                }).then(function (r) {
                    return r.json().then(function (d) { return { ok: r.ok, data: d }; });
                }).then(function (result) {
                    holdButton.disabled = false;
                    if (!result.ok) {
                        seatStatus.textContent = result.data.error || 'Those seats are no longer available.';
                        return;
                    }
                    holdToken.value = result.data.hold_token;
                    seatStatus.textContent = 'Seats held for 10 minutes ✓ Finish checkout to keep them.';
                }).catch(function () {
                    holdButton.disabled = false;
                    seatStatus.textContent = 'Could not hold seats — you can still continue and we will assign them at checkout.';
                });
            });
        }

        update();
    })();
    </script>
@endsection
