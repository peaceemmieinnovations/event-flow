<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Peace (peaceemmieinnovations@gmail.com) is Soirra's only admin and
     * only super admin. Other admin/super_admin rows are demoted: event
     * hosts keep organizer access scoped to their own events, the rest
     * become attendees.
     */
    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'role')) {
            return;
        }

        $owner = 'peaceemmieinnovations@gmail.com';

        if (Schema::hasTable('events') && Schema::hasColumn('events', 'user_id')) {
            $hostIds = DB::table('events')->whereNotNull('user_id')->distinct()->pluck('user_id');
            if ($hostIds->isNotEmpty()) {
                DB::table('users')->whereIn('id', $hostIds)
                    ->whereIn('role', ['admin', 'super_admin'])
                    ->whereRaw('LOWER(email) <> ?', [$owner])
                    ->update(['role' => 'organizer']);
            }
        }

        DB::table('users')
            ->whereIn('role', ['admin', 'super_admin'])
            ->whereRaw('LOWER(email) <> ?', [$owner])
            ->update(['role' => 'attendee']);

        DB::table('users')
            ->whereRaw('LOWER(email) = ?', [$owner])
            ->update(['role' => 'super_admin']);
    }

    public function down(): void
    {
        // Intentionally empty: do not restore other admins or lock Peace out.
    }
};
