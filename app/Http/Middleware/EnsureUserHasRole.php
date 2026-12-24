<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user?->hasAnyRole($roles)) {
            return $next($request);
        }

        // A signed-in attendee who opens /admin is usually looking for the
        // place to create or manage their own event, not the staff area.
        // Send them to their host dashboard instead of a bare 403. Writes
        // still get a hard 403.
        if ($user !== null && $request->isMethod('GET')) {
            return redirect()->route('host.events.index')->with(
                'status',
                'That admin area is for the Soirra team. You can create an event free here — Soirra only takes a ticket fee on paid tickets.',
            );
        }

        abort(403);
    }
}
