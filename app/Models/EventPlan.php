<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventPlan extends Model
{
    protected $fillable = [
        'user_id', 'event_id', 'title', 'event_type', 'audience',
        'guest_count', 'budget_amount', 'currency', 'city',
        'event_date', 'goal', 'status', 'ai_provider', 'plan',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'guest_count' => 'integer',
            'budget_amount' => 'integer',
            'plan' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return HasMany<PlanTask, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(PlanTask::class)->orderBy('sort_order');
    }

    /** @return HasMany<PlanBudgetItem, $this> */
    public function budgetItems(): HasMany
    {
        return $this->hasMany(PlanBudgetItem::class);
    }

    /** @return HasMany<PlanVendor, $this> */
    public function vendors(): HasMany
    {
        return $this->hasMany(PlanVendor::class);
    }

    public function estimatedTotal(): int
    {
        return (int) $this->budgetItems->sum('estimated_amount');
    }

    public function actualTotal(): int
    {
        return (int) $this->budgetItems->sum('actual_amount');
    }
}
