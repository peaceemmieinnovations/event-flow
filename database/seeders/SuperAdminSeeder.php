<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SuperAdminSeeder extends Seeder
{
    public const OWNER_EMAIL = 'peaceemmieinnovations@gmail.com';

    public function run(): void
    {
        // Peace is the only admin/super admin. Demote every other account
        // carrying those roles: hosts keep scoped organizer access to
        // their own events, everyone else returns to attendee.
        User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])
            ->whereRaw('LOWER(email) <> ?', [self::OWNER_EMAIL])
            ->whereHas('hostedEvents')
            ->update(['role' => User::ROLE_ORGANIZER]);
        User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])
            ->whereRaw('LOWER(email) <> ?', [self::OWNER_EMAIL])
            ->update(['role' => User::ROLE_ATTENDEE]);

        $owner = User::firstOrNew(['email' => self::OWNER_EMAIL]);

        if (! $owner->exists) {
            $owner->name = 'Soirra Owner';
            $owner->password = Hash::make(Str::password(32));
        }

        $owner->role = User::ROLE_SUPER_ADMIN;
        $owner->save();
    }
}
