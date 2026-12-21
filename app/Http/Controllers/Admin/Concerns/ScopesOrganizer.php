<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Admins and super admins see everything. Organizers only ever see and
 * touch their own events — promoting a host must never hand them the
 * whole platform's attendee data.
 */
trait ScopesOrganizer
{
    protected function isOrganizerOnly(Request $request): bool
    {
        return $request->user()?->role === User::ROLE_ORGANIZER;
    }

    /** @param Builder<Event> $query @return Builder<Event> */
    protected function scopeEvents(Request $request, Builder $query): Builder
    {
        return $this->isOrganizerOnly($request)
            ? $query->where('user_id', $request->user()->id)
            : $query;
    }

    protected function authorizeEvent(Request $request, ?Event $event): void
    {
        abort_unless($event !== null, 404);
        abort_if(
            $this->isOrganizerOnly($request) && $event->user_id !== $request->user()->id,
            403,
        );
    }
}
