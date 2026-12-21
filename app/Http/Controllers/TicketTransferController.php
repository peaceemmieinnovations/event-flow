<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Ticket;
use App\Services\CommunicationService;
use App\Services\TicketIssuer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Claim and transfer for individual attendee tickets.
 *
 * The 64-character token is the ticket credential (like a boarding pass):
 * whoever holds the link can transfer it, and transferring rotates the
 * token so the old QR code dies immediately. Claiming binds the ticket to
 * the signed-in account whose email matches the attendee email.
 */
class TicketTransferController extends Controller
{
    public function __construct(
        private readonly CommunicationService $communications,
        private readonly TicketIssuer $issuer,
    ) {}

    public function claim(Request $request, string $token): RedirectResponse
    {
        $ticket = $this->findTicket($token);
        $user = $request->user();

        if ($ticket->user_id !== null && $ticket->user_id !== $user->id) {
            return back()->with('error', 'This ticket has already been claimed by another account.');
        }

        if ($ticket->attendeeEmail() && Str::lower($ticket->attendeeEmail()) !== Str::lower($user->email)) {
            return back()->with('error', 'Sign in with the attendee email ('.$ticket->attendeeEmail().') to claim this ticket, or ask the buyer to transfer it to your email.');
        }

        $ticket->update(['user_id' => $user->id, 'claimed_at' => now()]);

        return to_route('attendee.tickets.show', $ticket->token)
            ->with('status', 'Ticket claimed. It now lives in My tickets.');
    }

    public function transfer(Request $request, string $token): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $ticket = $this->findTicket($token);

        if ($ticket->isCheckedIn() || $ticket->isCancelled() || $ticket->registration?->isCancelled()) {
            return back()->with('error', 'This ticket can no longer be transferred.');
        }

        $email = Str::lower(trim($data['email']));

        $duplicate = Ticket::query()
            ->where('event_id', $ticket->event_id)
            ->whereKeyNot($ticket->id)
            ->whereRaw('LOWER(attendee_email) = ?', [$email])
            ->where('status', '!=', Event::TICKET_STATUS_CANCELLED)
            ->exists();

        if ($duplicate) {
            return back()->withInput()->with('error', 'That person already has a ticket for this event.');
        }

        $ticket = DB::transaction(function () use ($ticket, $data, $email): Ticket {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            $locked->update([
                'attendee_first_name' => $data['first_name'],
                'attendee_last_name' => $data['last_name'],
                'attendee_email' => $email,
                'attendee_phone' => $data['phone'] ?? null,
                'user_id' => null,
                'claimed_at' => null,
                'transferred_at' => now(),
                'transfer_count' => $locked->transfer_count + 1,
                // Rotate the credential: the old link/QR stops working now.
                'token' => $this->issuer->uniqueToken(),
            ]);

            return $locked->fresh(['event', 'registration']);
        });

        $this->communications->ticketIssuedTo($ticket, force: true);

        return redirect()->route('events.show', $ticket->event)
            ->with('status', 'Ticket transferred to '.$email.'. Their new ticket and QR code have been emailed to them.');
    }

    private function findTicket(string $token): Ticket
    {
        abort_unless(strlen($token) === 64, 404);

        return Ticket::query()
            ->with(['event', 'registration'])
            ->where('token', $token)
            ->firstOrFail();
    }
}
