<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Models\Registration;
use Illuminate\Console\Command;

/**
 * Release seats held by unpaid checkouts after 30 minutes so abandoned
 * payments can never sell out an event or block re-registration.
 */
class ExpirePendingRegistrations extends Command
{
    protected $signature = 'soirra:expire-pending';

    protected $description = 'Cancel pending registrations older than 30 minutes and abandon their payments';

    public function handle(): int
    {
        $stale = Registration::query()
            ->where('status', Registration::STATUS_PENDING)
            ->where('registered_at', '<', now()->subMinutes(30))
            ->get();

        foreach ($stale as $registration) {
            $registration->payments()
                ->where('status', Payment::STATUS_PENDING)
                ->update(['status' => Payment::STATUS_ABANDONED]);
            $registration->update(['status' => Registration::STATUS_CANCELLED]);
        }

        $this->info("Expired {$stale->count()} pending registration(s).");

        return self::SUCCESS;
    }
}
