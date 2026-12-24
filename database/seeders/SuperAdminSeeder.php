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
        // Promote every existing owner account (Peace may have registered
        // before this seeder ever ran, which left him as an attendee and
        // locked him out of /admin with a 403).
        foreach (User::ownerEmails() as $email) {
            User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->update(['role' => User::ROLE_SUPER_ADMIN]);
        }

        $owner = User::firstOrNew(['email' => self::OWNER_EMAIL]);

        if (! $owner->exists) {
            $owner->name = 'Soirra Owner';
            $owner->password = Hash::make(Str::password(32));
        }

        $owner->role = User::ROLE_SUPER_ADMIN;
        $owner->save();
    }
}
