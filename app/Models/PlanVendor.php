<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanVendor extends Model
{
    public const STATUSES = ['shortlisted', 'contacted', 'quoted', 'booked', 'paid', 'rejected'];

    protected $fillable = [
        'event_plan_id', 'category', 'name', 'contact',
        'quote_amount', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return ['quote_amount' => 'integer'];
    }

    /** @return BelongsTo<EventPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(EventPlan::class, 'event_plan_id');
    }
}
