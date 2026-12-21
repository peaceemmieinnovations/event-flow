<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanTask extends Model
{
    protected $fillable = [
        'event_plan_id', 'phase', 'title', 'due_date', 'owner', 'is_done', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'is_done' => 'boolean'];
    }

    /** @return BelongsTo<EventPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(EventPlan::class, 'event_plan_id');
    }
}
