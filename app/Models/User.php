<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string $role
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_ORGANIZER = 'organizer';

    public const ROLE_ATTENDEE = 'attendee';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Roles that may operate the Soirra admin area.
     *
     * @var list<string>
     */
    public const STAFF_ROLES = [self::ROLE_ORGANIZER];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** @param  string|array<int|string, string>  $roles */
    public function hasRole(string|array $roles): bool
    {
        return in_array($this->role, (array) $roles, true);
    }

    /** @param  array<int|string, string>  $roles */
    public function hasAnyRole(array $roles): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Admin/super-admin authority belongs only to Peace's owner email,
        // even if a stale database row still carries one of those roles.
        $roles = array_diff($roles, [self::ROLE_ADMIN, self::ROLE_SUPER_ADMIN]);

        return $roles !== [] && $this->hasRole($roles);
    }

    public function isSuperAdmin(): bool
    {
        return $this->isOwnerEmail() && $this->hasRole(self::ROLE_SUPER_ADMIN);
    }

    /**
     * Whether this account may reach /admin.
     */
    public function isStaff(): bool
    {
        return $this->hasAnyRole(self::STAFF_ROLES);
    }

    /** @return list<string> */
    public static function ownerEmails(): array
    {
        return ['peaceemmieinnovations@gmail.com'];
    }

    public function isOwnerEmail(): bool
    {
        return in_array(strtolower(trim($this->email)), self::ownerEmails(), true);
    }

    /**
     * The owner is always super admin — but only once the email is proven
     * to belong to them, so nobody can register the owner's email first
     * and inherit the platform.
     */
    public function promoteOwnerIfVerified(): void
    {
        if ($this->isOwnerEmail() && $this->email_verified_at !== null && ! $this->isSuperAdmin()) {
            $this->forceFill(['role' => self::ROLE_SUPER_ADMIN])->save();
        }
    }

    /**
     * Anyone who creates an event becomes an organizer, which opens the
     * scoped organizer/host dashboard (their own events only). Admins and
     * the owner are never demoted.
     */
    public function promoteToOrganizer(): void
    {
        if ($this->role === self::ROLE_ATTENDEE) {
            $this->forceFill(['role' => self::ROLE_ORGANIZER])->save();
        }
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => 'Super Admin',
            self::ROLE_ADMIN => 'Administrator',
            self::ROLE_ORGANIZER => 'Organizer',
            default => 'Attendee',
        };
    }

    /**
     * Attendee-facing registrations identified by email.
     *
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'email', 'email');
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    /** @return HasMany<Event, $this> */
    public function hostedEvents(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}
