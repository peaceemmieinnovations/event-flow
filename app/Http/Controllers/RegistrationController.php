<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\{EventTable,PromoCode,Registration,TableSeat,TicketTier,Upsell};
use App\Services\PricingService;
use App\Services\CommunicationService;
use App\Services\PaymentProcessor;
use App\Services\PaystackGateway;
use App\Services\TicketIssuer;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RegistrationController extends Controller
{
    public function __construct(
        private readonly PaymentProcessor $payments,
        private readonly TicketIssuer $tickets,
        private readonly CommunicationService $communications,
    ) {}

    public function create(Request $request, Event $event): View|RedirectResponse
    {
        $state = $event->registrationOpenState();

        if (! $state['open']) {
            return redirect()
                ->route('events.show', $event)
                ->with('status', $this->closedMessage($state['reason']));
        }

        $event->load(['ticketTiers', 'customQuestions', 'upsells']);
        $seatMap = app(\App\Services\SeatService::class)->map($event);
        $selectedSeatIds = collect(old('seat_ids', $request->query('seat_ids', [])))
            ->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();

        return view('registrations.create', [
            'event' => $event,
            'spotsRemaining' => $event->spotsRemaining(),
            'tiers' => $event->ticketTiers,
            'questions' => $event->customQuestions,
            'upsells' => $event->upsells,
            'seatMap' => $seatMap,
            'selectedSeatIds' => $selectedSeatIds,
            'affiliateCode' => old('affiliate_code', $request->query('ref', $request->cookie('soirra_ref'))),
        ]);
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'organization' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            // Buy for yourself and/or others: buyer_attending + guest list.
            'buyer_attending' => ['nullable', 'boolean'],
            'attendees' => ['nullable', 'array', 'max:20'],
            'attendees.*.first_name' => ['required', 'string', 'max:100'],
            'attendees.*.last_name' => ['required', 'string', 'max:100'],
            'attendees.*.email' => ['required', 'email', 'max:255'],
            'attendees.*.phone' => ['nullable', 'string', 'max:40'],
            'ticket_tier_id'=>['nullable','integer'],'promo_code'=>['nullable','string','max:40'],'answers'=>['nullable','array'],'answers.*'=>['nullable'],'affiliate_code'=>['nullable','string','max:40'],'upsells'=>['nullable','array'],'upsells.*.id'=>['nullable','integer'],'upsells.*.quantity'=>['nullable','integer','min:0','max:20'],'seat_ids'=>['nullable','array','max:21'],'seat_ids.*'=>['integer'],'hold_token'=>['nullable','string','max:100'],
        ]);

        $buyerAttending = $request->boolean('buyer_attending', true);
        $attendees = $this->attendeeList($data, $buyerAttending);

        if ($attendees === []) {
            return back()->withInput()->withErrors([
                'attendees' => 'Add at least one attendee: tick "I am attending" or add a guest.',
            ]);
        }

        $emails = array_column($attendees, 'email');
        if (count($emails) !== count(array_unique($emails))) {
            return back()->withInput()->withErrors([
                'attendees' => 'Each attendee needs their own email address so they get their own ticket.',
            ]);
        }

        // Lazy expiry: stale pending orders release inventory/seats before capacity checks.
        app(\App\Services\ExpirePendingService::class)->expireEvent($event);

        try {
            $registration = DB::transaction(function () use ($event, $data, $request, $attendees, $buyerAttending, $emails): Registration {
                /** @var Event $locked */
                $locked = Event::query()->lockForUpdate()->findOrFail($event->id);

                $state = $locked->registrationOpenState();
                if (! $state['open']) {
                    throw new HttpException(409, $this->closedMessage($state['reason']));
                }

                $remaining = $locked->spotsRemaining();
                if ($remaining !== null && count($attendees) > $remaining) {
                    throw new HttpException(409, $remaining === 0
                        ? 'This event is fully booked.'
                        : "Only {$remaining} place(s) left, but you asked for ".count($attendees).' tickets.');
                }

                // An attendee email may hold only one active ticket per event,
                // whoever bought it. The buyer may still buy for others.
                $taken = $locked->activeRegistrations()
                    ->get()
                    ->flatMap(fn (Registration $r) => array_column($r->attendeeList(), 'email'))
                    ->map(fn ($email) => Str::lower((string) $email))
                    ->all();

                foreach ($emails as $email) {
                    if (in_array($email, $taken, true)) {
                        throw new HttpException(409, "{$email} already has a ticket for this event.");
                    }
                }

                $hasTiers = $locked->ticketTiers()->exists();
                $tier = !empty($data['ticket_tier_id']) ? TicketTier::where('event_id',$locked->id)->lockForUpdate()->find($data['ticket_tier_id']) : null;
                if ($hasTiers && !$tier) throw new HttpException(422,'Please choose a ticket type.');
                if (!empty($data['ticket_tier_id']) && (!$tier || !$tier->onSale() || ($tier->remaining()!==null && $tier->remaining()<count($attendees)))) throw new HttpException(409,'That ticket tier is sold out or not on sale for '.count($attendees).' attendee(s).');
                $promoCode = trim((string) ($data['promo_code'] ?? ''));
                $promo = $promoCode !== '' ? PromoCode::where('event_id',$locked->id)->where('code',Str::upper($promoCode))->lockForUpdate()->first() : null;
                if ($promoCode !== '' && (!$promo || !$promo->usable())) throw new HttpException(409,'That promo code is not valid.');
                $answers = $this->validatedAnswers($locked, $data['answers'] ?? []);
                $upsellRows = $this->validatedUpsells($locked, $data['upsells'] ?? []);
                $seatIds = collect($data['seat_ids'] ?? [])->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
                if ($locked->tables()->exists() && count($seatIds) !== count($attendees)) {
                    throw new HttpException(422,'Pick one seat per attendee ('.count($attendees).' needed, '.count($seatIds).' picked).');
                }
                if (count($seatIds) !== count($data['seat_ids'] ?? [])) throw new HttpException(422,'Each seat can only be picked once.');
                $tables=$seatIds?EventTable::where('event_id',$locked->id)->whereIn('id',TableSeat::where('event_id',$locked->id)->whereIn('id',$seatIds)->pluck('event_table_id'))->get()->all():[];
                if($seatIds && TableSeat::where('event_id',$locked->id)->whereIn('id',$seatIds)->count()!==count($seatIds)) throw new HttpException(422,'Some seats do not exist.');
                $quote=app(PricingService::class)->quote($locked,count($attendees),$tier,$promo,$upsellRows,$tables);
                $registration = $locked->registrations()->create([
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'email' => Str::lower($data['email']),
                    'phone' => $data['phone'] ?? null,
                    'organization' => $data['organization'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'user_id' => $request->user()?->id,
                    'reference' => $this->newReference(),
                    'quantity' => count($attendees),
                    'buyer_attending' => $buyerAttending,
                    'attendees' => $attendees,
                    'status' => $locked->requires_approval ? Registration::STATUS_PENDING_APPROVAL : ((($quote['total']??1)===0) ? Registration::STATUS_CONFIRMED : Registration::STATUS_PENDING),
                    'registered_at' => now(),
                    'ticket_tier_id'=>$tier?->id,'promo_code_id'=>$promo?->id,'discount_amount'=>$quote['discount'],
                    'total_amount'=>$quote['total'],'answers'=>$answers ?: null,
                    'affiliate_code'=>!empty($data['affiliate_code'])?Str::upper($data['affiliate_code']):($request->cookie('soirra_ref')?:null),
                    'approval_status'=>$locked->requires_approval?'pending':'approved',
                ]);
                if($seatIds){ if(count($seatIds)!==count($attendees)) throw new HttpException(422,'Pick one seat per attendee.'); app(\App\Services\SeatService::class)->assign($registration,$seatIds,$data['hold_token']??null); }
                foreach($upsellRows as $u){ $registration->upsellItems()->create(['upsell_id'=>$u['model']->id,'quantity'=>$u['quantity'],'amount'=>$u['model']->price_amount*$u['quantity']]); }
                app(PricingService::class)->reserve($registration);
                return $registration;
            });
        } catch (HttpException|\DomainException $exception) {
            return back()->withInput()->withErrors(['email' => $exception->getMessage()]);
        } catch (QueryException $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors(['email' => 'We could not complete that registration. Please try again.']);
        }

        $request->session()->put('registration_reference', $registration->reference);

        if ($registration->status === Registration::STATUS_PENDING_APPROVAL) {
            return to_route('registrations.confirmation', $registration)->with('status','Registration received — awaiting organizer approval.');
        }
        if (($registration->total_amount ?? 1) === 0) {
            app(PricingService::class)->reserve($registration);
            app(PricingService::class)->commission($registration);
            $this->tickets->issueAll($registration);
            app(\App\Services\SeatService::class)->linkTickets($registration);
            $this->communications->resend($registration);

            return to_route('registrations.confirmation', $registration);
        }

        $payment = $this->payments->initiate($registration);

        return redirect()->away(app(PaystackGateway::class)->initialize($payment, $registration->email));
    }

    /**
     * Keep only this event's questions, honouring each question's type:
     * text (string), select (one of its options), checkbox (boolean).
     *
     * @param  array<int|string, mixed>  $input
     * @return array<int, string|bool>
     */
    private function validatedAnswers(Event $event, array $input): array
    {
        $answers = [];
        foreach ($event->customQuestions()->get() as $question) {
            $value = $input[$question->id] ?? null;
            if ($question->type === 'checkbox') {
                $answers[$question->id] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                if ($question->required && ! $answers[$question->id]) {
                    throw new HttpException(422, 'Please confirm: '.$question->label);
                }
                continue;
            }
            $value = is_scalar($value) ? trim((string) $value) : '';
            if ($question->required && $value === '') {
                throw new HttpException(422, 'Please answer: '.$question->label);
            }
            if ($value !== '' && $question->type === 'select' && is_array($question->options) && $question->options !== []
                && ! in_array($value, array_map('strval', $question->options), true)) {
                throw new HttpException(422, 'Please choose a valid option for: '.$question->label);
            }
            if (mb_strlen($value) > 1000) {
                throw new HttpException(422, 'Answer is too long for: '.$question->label);
            }
            if ($value !== '') {
                $answers[$question->id] = $value;
            }
        }

        return $answers;
    }

    /**
     * Merge duplicate upsell rows, drop zero quantities, and enforce that
     * every upsell belongs to this event, is active and has stock left.
     *
     * @param  array<int, array{id?: mixed, quantity?: mixed}>  $input
     * @return list<array{model: Upsell, quantity: int}>
     */
    private function validatedUpsells(Event $event, array $input): array
    {
        $quantities = [];
        foreach ($input as $row) {
            $quantity = (int) ($row['quantity'] ?? 0);
            if ($quantity <= 0) {
                continue;
            }
            $id = (int) ($row['id'] ?? 0);
            $quantities[$id] = ($quantities[$id] ?? 0) + $quantity;
        }

        $rows = [];
        foreach ($quantities as $id => $quantity) {
            if ($quantity > 20) {
                throw new HttpException(422, 'You can add at most 20 of each extra.');
            }
            $upsell = Upsell::where('event_id', $event->id)->where('active', true)->lockForUpdate()->find($id);
            if (! $upsell) {
                throw new HttpException(422, 'One of the extras you picked is no longer available.');
            }
            $remaining = $upsell->inventory === null ? null : max(0, $upsell->inventory - $upsell->sold_count);
            if ($remaining !== null && $quantity > $remaining) {
                throw new HttpException(409, $remaining === 0
                    ? $upsell->name.' is sold out.'
                    : 'Only '.$remaining.' left of '.$upsell->name.'.');
            }
            $rows[] = ['model' => $upsell, 'quantity' => $quantity];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{first_name: string, last_name: string, email: string, phone: ?string}>
     */
    private function attendeeList(array $data, bool $buyerAttending): array
    {
        $attendees = [];

        if ($buyerAttending) {
            $attendees[] = [
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => Str::lower(trim($data['email'])),
                'phone' => $data['phone'] ?? null,
            ];
        }

        foreach ($data['attendees'] ?? [] as $guest) {
            $attendees[] = [
                'first_name' => $guest['first_name'],
                'last_name' => $guest['last_name'],
                'email' => Str::lower(trim($guest['email'])),
                'phone' => $guest['phone'] ?? null,
            ];
        }

        return $attendees;
    }

    /**
     * The confirmation page is only reachable by the browser that submitted the
     * registration, so a reference alone is never enough to read a result.
     */
    public function confirmation(Request $request, Registration $registration): View|RedirectResponse
    {
        abort_unless($this->owns($request, $registration), 404);

        $registration->load([
            'event',
            'ticket', 'tickets',
            'payments' => fn ($query) => $query->latest('id'),
        ]);

        if ($registration->isPending()) {
            return view('registrations.confirmation', [
                'registration' => $registration,
                'payment' => $registration->latestPayment,
            ]);
        }

        return view('registrations.confirmation', [
            'registration' => $registration,
            'payment' => $registration->successfulPayment,
        ]);
    }

    public function resend(Request $request, Registration $registration): RedirectResponse
    {
        abort_unless($this->owns($request, $registration), 404);

        $registration->load('ticket');

        $this->communications->resend($registration);

        return back()->with('status', 'We have resent your confirmation email.');
    }

    /**
     * Ownership is the session reference the browser was given at submission time,
     * or the signed-in account the registration was created against.
     *
     * Both sides are compared for identity against a non-null account id: a guest
     * registration has a null user_id, and a null-on-null comparison would let any
     * visitor read anyone else's result.
     */
    private function owns(Request $request, Registration $registration): bool
    {
        if ($request->session()->get('registration_reference') === $registration->reference) {
            return true;
        }

        $userId = $request->user()?->id;

        return $userId !== null && $registration->user_id !== null && $userId === $registration->user_id;
    }

    private function newReference(): string
    {
        return 'SR-'.Str::upper(Str::random(8));
    }

    private function closedMessage(?string $reason): string
    {
        return match ($reason) {
            'full' => 'This event is fully booked.',
            'deadline_passed' => 'Registration for this event has closed.',
            'cancelled' => 'This event has been cancelled.',
            'past' => 'This event has already taken place.',
            default => 'Registration is not available for this event.',
        };
    }
}
