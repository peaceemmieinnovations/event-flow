<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Peace created his account like a normal user, so it was an attendee
     * and /admin returned 403. Promote the existing owner account(s) to
     * super_admin, and anyone already hosting an event to organizer so
     * their host/organizer dashboard opens. Nobody is demoted.
     */
    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'role')) {
            return;
        }

        $ownerEmails = array_values(array_filter(array_map(
            fn (string $email): string => strtolower(trim($email)),
            explode(',', (string) env('SOIRRA_OWNER_EMAILS', 'peaceemmieinnovations@gmail.com,peacefolorunso86@gmail.com')),
        )));

        foreach ($ownerEmails as $email) {
            DB::table('users')
                ->whereRaw('LOWER(email) = ?', [$email])
                ->update(['role' => 'super_admin']);
        }

        if (Schema::hasTable('events') && Schema::hasColumn('events', 'user_id')) {
            $hostIds = DB::table('events')->whereNotNull('user_id')->distinct()->pluck('user_id');

            if ($hostIds->isNotEmpty()) {
                DB::table('users')
                    ->whereIn('id', $hostIds)
                    ->where('role', 'attendee')
                    ->update(['role' => 'organizer']);
            }
        }
    }

    public function down(): void
    {
        // Intentionally empty: rolling back must not lock the owner out
        // of their own platform or demote working organizers.
    }
};
