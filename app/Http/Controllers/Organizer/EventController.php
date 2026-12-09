<?php

namespace App\Http\Controllers\Organizer;

use App\Actions\Events\CancelEvent;
use App\Actions\Events\CreateEvent;
use App\Actions\Events\PublishEvent;
use App\Actions\Events\UpdateEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class EventController extends Controller
{
    /**
     * Create a draft event for the authenticated organizer.
     */
    public function store(StoreEventRequest $request, CreateEvent $createEvent): RedirectResponse
    {
        $organizerProfile = $request->user()->organizerProfile;

        if ($organizerProfile === null) {
            abort(403);
        }

        $createEvent->handle($organizerProfile, $request->validated());

        return to_route('organizer.dashboard')
            ->with('success', 'Event draft created.');
    }

    /**
     * Update an event owned by the authenticated organizer.
     */
    public function update(UpdateEventRequest $request, Event $event, UpdateEvent $updateEvent): RedirectResponse
    {
        $updateEvent->handle($event, $request->validated());

        return to_route('organizer.dashboard')
            ->with('success', 'Event updated.');
    }

    /**
     * Publish a draft event.
     */
    public function publish(Event $event, PublishEvent $publishEvent): RedirectResponse
    {
        Gate::authorize('publish', $event);

        $publishEvent->handle($event);

        return to_route('organizer.dashboard')
            ->with('success', 'Event published.');
    }

    /**
     * Cancel a draft or published event.
     */
    public function cancel(Event $event, CancelEvent $cancelEvent): RedirectResponse
    {
        Gate::authorize('cancel', $event);

        $cancelEvent->handle($event);

        return to_route('organizer.dashboard')
            ->with('success', 'Event cancelled.');
    }
}
