<?php

namespace App\Http\Controllers\Public;

use App\Enums\EventStatus;
use App\Enums\EventType;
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
