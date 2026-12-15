<?php

namespace App\Http\Controllers\Public;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BrowseEventsRequest;
use App\Models\Category;
use App\Models\Event;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    /**
     * Browse published events that have not ended yet.
     */
    public function index(BrowseEventsRequest $request): Response
    {
        $filters = $request->validated();
        $search = trim((string) ($filters['q'] ?? ''));
        $categorySlug = $filters['category'] ?? null;
        $type = $filters['type'] ?? null;
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        $category = $categorySlug === null
            ? null
            : Category::query()->where('slug', $categorySlug)->first();

        $events = Event::query()
            ->with('category:id,name,slug')
            ->where('status', EventStatus::Published)
            ->where('ends_at', '>=', now())
            ->when($search !== '', fn (Builder $query) => $this->applySearch($query, $search))
            ->when($categorySlug !== null, fn (Builder $query) => $query->where('category_id', $category?->id ?? 0))
            ->when($type !== null, fn (Builder $query) => $query->where('event_type', $type))
            ->when($from !== null, fn (Builder $query) => $query->where('starts_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($to !== null, fn (Builder $query) => $query->where('starts_at', '<=', Carbon::parse($to)->endOfDay()))
            ->orderBy('starts_at')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Event $event): array => $this->eventCard($event));

        return Inertia::render('events/Index', [
            'events' => $events,
            'filters' => [
                'q' => $search,
                'category' => $categorySlug,
                'type' => $type,
                'from' => $from,
                'to' => $to,
            ],
            'categories' => Category::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['slug', 'name']),
        ]);
    }

    /**
     * Show a published event, or a cancelled event that was previously published.
     */
    public function show(Event $event): Response
    {
        $isPubliclyReachable = $event->status === EventStatus::Published
            || ($event->status === EventStatus::Cancelled && $event->published_at !== null);

        abort_unless($isPubliclyReachable, 404);

        $event->load(['category:id,name,slug', 'organizerProfile:id,display_name,description']);

        $timezone = $event->timezone ?? config('app.timezone');
        $registrationStatus = $this->registrationStatus($event, $timezone);

        return Inertia::render('events/Show', [
            'event' => [
                'slug' => $event->slug,
                'title' => $event->title,
                'summary' => $event->summary,
                'description' => $event->description,
                'category' => $event->category === null ? null : [
                    'name' => $event->category->name,
                    'slug' => $event->category->slug,
                ],
                'event_type' => $event->event_type->value,
                'status' => $event->status->value,
                'status_label' => $event->status->label(),
                'starts_at_display' => $this->displayDateTime($event->starts_at, $timezone),
                'ends_at_display' => $this->displayDateTime($event->ends_at, $timezone),
                'registration_opens_at_display' => $this->displayDateTime($event->registration_opens_at, $timezone),
                'registration_closes_at_display' => $this->displayDateTime($event->registration_closes_at, $timezone),
                'timezone' => $event->timezone,
                'venue_name' => $event->venue_name,
                'venue_address' => $event->venue_address,
                'capacity' => $event->capacity,
                'organizer' => $event->organizerProfile === null ? null : [
                    'display_name' => $event->organizerProfile->display_name,
                    'description' => $event->organizerProfile->description,
                ],
                'registration_status' => $registrationStatus['status'],
                'registration_status_label' => $registrationStatus['label'],
            ],
        ]);
    }

    /**
     * Match the search term against public event fields.
     */
    private function applySearch(Builder $query, string $search): void
    {
        $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

        $query->where(function (Builder $query) use ($term): void {
            $query->whereLike('title', $term, false)
                ->orWhereLike('summary', $term, false)
                ->orWhereLike('description', $term, false)
                ->orWhereLike('venue_name', $term, false)
                ->orWhereLike('venue_address', $term, false);
        });
    }

    /**
     * @return array{status: string, label: string}
     */
    private function registrationStatus(Event $event, string $timezone): array
    {
        if ($event->status === EventStatus::Cancelled) {
            return ['status' => 'cancelled', 'label' => 'Event cancelled'];
        }

        if ($event->ends_at !== null && now()->gte($event->ends_at)) {
            return ['status' => 'closed', 'label' => 'Event has ended'];
        }

        if ($event->registration_opens_at === null || $event->registration_closes_at === null) {
            return ['status' => 'closed', 'label' => 'Registration is not available'];
        }

        if (now()->lt($event->registration_opens_at)) {
            $opensAt = $this->displayDateTime($event->registration_opens_at, $timezone);

            return ['status' => 'not_open', 'label' => "Registration opens {$opensAt}"];
        }

        if (now()->gte($event->registration_closes_at)) {
            return ['status' => 'closed', 'label' => 'Registration closed'];
        }

        $confirmedRegistrations = $event->registrations()
            ->where('status', RegistrationStatus::Confirmed)
            ->count();

        if ($event->capacity !== null && $confirmedRegistrations >= $event->capacity) {
            return ['status' => 'closed', 'label' => 'Event is full'];
        }

        return ['status' => 'open', 'label' => 'Registration is open'];
    }

    private function displayDateTime(?Carbon $value, string $timezone): ?string
    {
        return $value?->copy()->setTimezone($timezone)->format('D, M j, Y g:i A');
    }

    /**
     * @return array<string, mixed>
     */
    private function eventCard(Event $event): array
    {
        $timezone = $event->timezone ?? config('app.timezone');

        return [
            'id' => $event->id,
            'slug' => $event->slug,
            'title' => $event->title,
            'summary' => $event->summary,
            'category' => $event->category?->name,
            'category_slug' => $event->category?->slug,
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
}
