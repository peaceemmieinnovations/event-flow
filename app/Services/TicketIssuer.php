<?php

namespace App\Services;

use App\Models\Registration;
use App\Models\Ticket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketIssuer
{
    /**
     * Issue the first ticket that belongs to a registration.
     * Kept for legacy callers; group orders use {@see self::issueAll()}.
     */
    public function issue(Registration $registration): Ticket
    {
        return $this->issueAll($registration)->first();
    }

    /**
     * Issue one ticket per attendee — buyer and every guest they bought for.
     * Each ticket has its own number, secure token and QR code, so every
     * attendee can verify and check in by themselves.
     *
     * Idempotent: replayed payments/webhooks return the same tickets,
     * matched by attendee email, never duplicates.
     *
     * @return Collection<int, Ticket>
     */
    public function issueAll(Registration $registration): Collection
    {
        return DB::transaction(function () use ($registration): Collection {
            $locked = Registration::query()->lockForUpdate()->findOrFail($registration->id);
            $existingAll = $locked->tickets()->lockForUpdate()->get();
            if ($existingAll->count() >= max(1, (int) $locked->quantity)) { return $existingAll; }
            $tickets = collect();

            foreach ($locked->attendeeList() as $attendee) {
                $email = Str::lower(trim((string) ($attendee['email'] ?? '')));

                $existing = $locked->tickets()
                    ->whereRaw('LOWER(attendee_email) = ?', [$email])
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $tickets->push($existing);
                    continue;
                }

                $tickets->push(Ticket::create([
                    'registration_id' => $locked->id,
                    'event_id' => $locked->event_id,
                    'ticket_number' => $this->uniqueTicketNumber(),
                    'token' => $this->uniqueToken(),
                    'ticket_type' => 'general',
                    'attendee_first_name' => $attendee['first_name'] ?? null,
                    'attendee_last_name' => $attendee['last_name'] ?? null,
                    'attendee_email' => $email !== '' ? $email : null,
                    'attendee_phone' => $attendee['phone'] ?? null,
                    'user_id' => $email !== '' && Str::lower($locked->email) === $email
                        ? $locked->user_id
                        : null,
                    'status' => 'valid',
                ]));
            }

            return $tickets;
        });
    }

    public function uniqueTicketNumber(): string
    {
        do {
            $number = 'SR-'.Str::upper(Str::random(6));
        } while (Ticket::query()->where('ticket_number', $number)->exists());

        return $number;
    }

    public function uniqueToken(): string
    {
        do {
            $token = Str::random(64);
        } while (Ticket::query()->where('token', $token)->exists());

        return $token;
    }
}
