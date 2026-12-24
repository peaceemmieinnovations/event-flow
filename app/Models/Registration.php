<?php

namespace App\Models;

use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;

class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory, Notifiable;

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_ATTENDED = 'attended';
    public const STATUS_PENDING_APPROVAL = 'pending_approval';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_CANCELLED,
        self::STATUS_ATTENDED,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'event_id',
        'user_id',
        'reference',
        'quantity',
        'buyer_attending',
        'attendees',
        'first_name',
        'last_name',
        'email',
        'phone',
        'organization',
        'notes',
        'status',
        'registered_at','ticket_tier_id','promo_code_id','discount_amount','total_amount','approval_status','answers','affiliate_code','seat_ids','inventory_reserved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'quantity' => 'integer',
            'buyer_attending' => 'boolean',
            'attendees' => 'array','answers'=>'array','seat_ids'=>'array','discount_amount'=>'integer','total_amount'=>'integer','inventory_reserved_at'=>'datetime',
        ];
    }

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasOne<Ticket, $this> */
    public function ticket(): HasOne
    {
        return $this->hasOne(Ticket::class);
    }

    /**
     * The plural counterpart of {@see self::ticket()}, used for counts on the
     * admin registration screen.
     *
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<CommunicationLog, $this> */
    public function communicationLogs(): HasMany
    {
        return $this->hasMany(CommunicationLog::class);
    }

    /** @return HasOne<Payment, $this> */
    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    /** @return HasOne<Payment, $this> */
    public function successfulPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->where('status', Payment::STATUS_SUCCESSFUL);
    }

    /**
     * Attendees are identified by the email captured at registration, so mail
     * notifications never depend on an account existing.
     */
    public function ticketTier(){return $this->belongsTo(TicketTier::class);}
    public function promoCode(){return $this->belongsTo(PromoCode::class);}
    public function upsellItems(){return $this->hasMany(RegistrationUpsell::class);}
    public function routeNotificationForMail(): string
    {
        return $this->email;
    }

    /**
     * Attendees captured at checkout. Falls back to the buyer for legacy
     * single registrations created before group tickets.
     *
     * @return list<array{first_name: string, last_name: string, email: string, phone: ?string}>
     */
    public function attendeeList(): array
    {
        if (is_array($this->attendees) && $this->attendees !== []) {
            return array_values($this->attendees);
        }

        return [[
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
        ]];
    }

    public function attendeeName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isAttended(): bool
    {
        return $this->status === self::STATUS_ATTENDED;
    }
}
