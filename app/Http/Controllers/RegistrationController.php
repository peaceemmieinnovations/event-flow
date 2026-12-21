<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\{PromoCode,Registration,TicketTier,Upsell};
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

    public function create(Event $event): View|RedirectResponse
    {
        $state = $event->registrationOpenState();

        if (! $state['open']) {
            return redirect()
                ->route('events.show', $event)
                ->with('status', $this->closedMessage($state['reason']));
        }

        return view('registrations.create', [
            'event' => $event,
            'spotsRemaining' => $event->spotsRemaining(),
        ]);
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'organization' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            // Buy for yourself and/or others: buyer_attending + guest list.
            'buyer_attending' => ['nullable', 'boolean'],
            'attendees' => ['nullable', 'array', 'max:20'],
            'attendees.*.first_name' => ['required', 'string', 'max:100'],
            'attendees.*.last_name' => ['required', 'string', 'max:100'],
            'attendees.*.email' => ['required', 'email', 'max:255'],
            'attendees.*.phone' => ['nullable', 'string', 'max:40'],
            'ticket_tier_id'=>['nullable','integer'],'promo_code'=>['nullable','string','max:40'],'answers'=>['nullable','array'],'affiliate_code'=>['nullable','string','max:40'],'upsells'=>['nullable','array'],'upsells.*.id'=>['required','integer'],'upsells.*.quantity'=>['nullable','integer','min:1','max:20'],'seat_ids'=>['nullable','array','max:21'],'seat_ids.*'=>['integer'],'hold_token'=>['nullable','string'],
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

                $tier = !empty($data['ticket_tier_id']) ? TicketTier::where('event_id',$locked->id)->lockForUpdate()->find($data['ticket_tier_id']) : null;
                if (!empty($data['ticket_tier_id']) && (!$tier || !$tier->onSale() || ($tier->remaining()!==null && $tier->remaining()<count($attendees)))) throw new HttpException(409,'That ticket tier is sold out or not on sale.');
                $promo = !empty($data['promo_code']) ? PromoCode::where('event_id',$locked->id)->where('code',Str::upper($data['promo_code']))->lockForUpdate()->first() : null;
                if (!empty($data['promo_code']) && (!$promo || !$promo->usable())) throw new HttpException(409,'That promo code is not valid.');
                foreach ($locked->customQuestions()->where('required',true)->get() as $q) {
                    if (empty($data['answers'][$q->id] ?? null)) throw new HttpException(422,'Please answer: '.$q->label);
                }
                $upsellRows=[]; foreach($data['upsells']??[] as $u){ $m=Upsell::where('event_id',$locked->id)->where('active',true)->lockForUpdate()->find($u['id']??0); if($m) $upsellRows[]=['model'=>$m,'quantity'=>(int)($u['quantity']??1)]; }
                $quote=app(PricingService::class)->quote($locked,count($attendees),$tier,$promo,$upsellRows);
                $registration = $locked->registrations()->create([
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'email' => Str::lower($data['email']),
                    'phone' => $data['phone'],
                    'organization' => $data['organization'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'user_id' => $request->user()?->id,
                    'reference' => $this->newReference(),
                    'quantity' => count($attendees),
                    'buyer_attending' => $buyerAttending,
                    'attendees' => $attendees,
                    'status' => $locked->requires_approval ? Registration::STATUS_PENDING_APPROVAL : (($locked->isFree()||($quote['total']??1)===0) ? Registration::STATUS_CONFIRMED : Registration::STATUS_PENDING),
                    'registered_at' => now(),
                    'ticket_tier_id'=>$tier?->id,'promo_code_id'=>$promo?->id,'discount_amount'=>$quote['discount'],
                    'total_amount'=>$quote['total'],'answers'=>$data['answers']??null,
                    'affiliate_code'=>!empty($data['affiliate_code'])?Str::upper($data['affiliate_code']):($request->cookie('soirra_ref')?:null),
                    'approval_status'=>$locked->requires_approval?'pending':'approved',
                ]);
                if(!empty($data['seat_ids'])){ if(count($data['seat_ids'])!==count($attendees)) throw new HttpException(422,'Pick one seat per attendee.'); app(\App\Services\SeatService::class)->assign($registration,$data['seat_ids'],$data['hold_token']??null); }
                foreach($upsellRows as $u){ $registration->upsellItems()->create(['upsell_id'=>$u['model']->id,'quantity'=>$u['quantity'],'amount'=>$u['model']->price_amount*$u['quantity']]); }
                return $registration;
            });
        } catch (HttpException $exception) {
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
        if ($event->isFree() || ($registration->total_amount ?? 1) === 0) {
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
                'phone' => $data['phone'],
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
