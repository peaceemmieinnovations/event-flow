<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanBudgetItem extends Model
{
    protected $fillable = [
        'event_plan_id', 'category', 'label',
        'estimated_amount', 'actual_amount', 'is_paid',
    ];

    protected function casts(): array
    {
        return [
            'estimated_amount' => 'integer',
            'actual_amount' => 'integer',
            'is_paid' => 'boolean',
        ];
    }

    /** @return BelongsTo<EventPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(EventPlan::class, 'event_plan_id');
    }
}
