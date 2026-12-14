<?php

namespace App\Http\Controllers\Public;

use App\Actions\Registrations\RegisterForEvent;
use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    /**
     * Register the authenticated attendee for a free event.
     */
    public function store(Request $request, Event $event, RegisterForEvent $registerForEvent): RedirectResponse
    {
        $registerForEvent->handle($event, $request->user());

        return to_route('events.show', $event)
            ->with('success', 'Registration confirmed.');
    }
}
