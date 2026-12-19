<?php

namespace App\Http\Controllers\Organizer;

use App\Actions\Events\CancelEvent;
use App\Actions\Events\CreateEvent;
use App\Actions\Events\PublishEvent;
use App\Actions\Events\UpdateEvent;
use App\Enums\EventType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Category;
use App\Models\Event;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    /**
     * List the authenticated organizer's events.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $organizerProfile = $request->user()->organizerProfile;

        if ($organizerProfile === null) {
            return to_route('organizer.onboarding');
        }

        $events = $organizerProfile->events()
            ->orderByDesc('created_at')
            ->paginate(12)
            ->through(fn (Event $event): array => $this->eventSummary($event));

        return Inertia::render('organizer/events/Index', [
            'events' => $events,
        ]);
    }

    /**
     * Show the event creation form.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        if ($request->user()->organizerProfile === null) {
            return to_route('organizer.onboarding');
        }

        return Inertia::render('organizer/events/Create', [
            'categories' => $this->categoryOptions(),
        ]);
    }

    /**
     * Show the event editor.
     */
    public function edit(Event $event): Response
    {
        Gate::authorize('update', $event);

        return Inertia::render('organizer/events/Edit', [
            'event' => $this->eventFormData($event),
            'categories' => $this->categoryOptions(),
        ]);
    }

    /**
     * Create a draft event for the authenticated organizer.
     */
    public function store(StoreEventRequest $request, CreateEvent $createEvent): RedirectResponse
    {
        $organizerProfile = $request->user()->organizerProfile;

        if ($organizerProfile === null) {
            abort(403);
        }

        $event = $createEvent->handle($organizerProfile, $request->validated());

        return to_route('organizer.events.edit', $event)
            ->with('success', 'Event draft created.');
    }

    /**
     * Update an event owned by the authenticated organizer.
     */
    public function update(UpdateEventRequest $request, Event $event, UpdateEvent $updateEvent): RedirectResponse
    {
        $updateEvent->handle($event, $request->validated());

        return to_route('organizer.events.edit', $event)
            ->with('success', 'Event updated.');
    }

    /**
     * Publish a draft event.
     */
    public function publish(Event $event, PublishEvent $publishEvent): RedirectResponse
    {
        Gate::authorize('publish', $event);

        $publishEvent->handle($event);

        return to_route('organizer.events.edit', $event)
            ->with('success', 'Event published.');
    }

    /**
     * Cancel a draft or published event.
     */
    public function cancel(Request $request, Event $event, CancelEvent $cancelEvent): RedirectResponse
    {
        Gate::authorize('cancel', $event);

        $cancelEvent->handle($event, $request->user());

        return to_route('organizer.events.index')
            ->with('success', 'Event cancelled.');
    }

    /**
     * @return Collection<int, Category>
     */
    private function categoryOptions(): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * @return array<string, mixed>
     */
    private function eventSummary(Event $event): array
    {
        $timezone = $event->timezone ?? config('app.timezone');

        return [
            'id' => $event->id,
            'title' => $event->title,
            'status' => $event->status->value,
            'status_label' => $event->status->label(),
            'event_type' => $event->event_type->value,
            'starts_at_display' => $event->starts_at
                ?->copy()
                ->setTimezone($timezone)
                ->format('M j, Y g:i A'),
            'timezone' => $event->timezone,
            'venue' => $event->event_type === EventType::InPerson ? $event->venue_name : 'Online',
            'capacity' => $event->capacity,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function eventFormData(Event $event): array
    {
        $timezone = $event->timezone ?? config('app.timezone');

        return [
            'id' => $event->id,
            'title' => $event->title,
            'slug' => $event->slug,
            'summary' => $event->summary,
            'description' => $event->description,
            'category_id' => $event->category_id,
            'event_type' => $event->event_type->value,
            'venue_name' => $event->venue_name,
            'venue_address' => $event->venue_address,
            'online_url' => $event->online_url,
            'starts_at_local' => $event->starts_at
                ?->copy()
                ->setTimezone($timezone)
                ->format('Y-m-d\TH:i'),
            'ends_at_local' => $event->ends_at
                ?->copy()
                ->setTimezone($timezone)
                ->format('Y-m-d\TH:i'),
            'timezone' => $event->timezone ?? config('app.timezone'),
            'registration_opens_at_local' => $event->registration_opens_at
                ?->copy()
                ->setTimezone($timezone)
                ->format('Y-m-d\TH:i'),
            'registration_closes_at_local' => $event->registration_closes_at
                ?->copy()
                ->setTimezone($timezone)
                ->format('Y-m-d\TH:i'),
            'capacity' => $event->capacity,
            'status' => $event->status->value,
            'status_label' => $event->status->label(),
        ];
    }
}
