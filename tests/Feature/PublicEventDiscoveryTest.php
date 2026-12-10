<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Category;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicEventDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_see_only_published_upcoming_events(): void
    {
        $published = $this->publishedEvent(['title' => 'Published Event']);

        $this->publishedEvent([
            'title' => 'Past Event',
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
        ]);
        Event::factory()->published()->create([
            'title' => 'Cancelled Event',
            'status' => EventStatus::Cancelled,
            'cancelled_at' => now(),
        ]);
        Event::factory()->published()->create([
            'title' => 'Completed Event',
            'status' => EventStatus::Completed,
        ]);
        Event::factory()->create(['title' => 'Draft Event']);

        $this->get('/events')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('events/Index')
                ->has('events.data', 1)
                ->where('events.data.0.id', $published->id)
                ->where('events.data.0.title', 'Published Event')
            );
    }

    public function test_events_are_ordered_by_start_time(): void
    {
        $later = $this->publishedEvent([
            'title' => 'Later Event',
            'starts_at' => now()->addWeeks(2),
        ]);
        $sooner = $this->publishedEvent([
            'title' => 'Sooner Event',
            'starts_at' => now()->addWeek(),
        ]);

        $this->get('/events')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 2)
                ->where('events.data.0.id', $sooner->id)
                ->where('events.data.1.id', $later->id)
            );
    }

    public function test_search_is_case_insensitive_and_matches_title_and_venue(): void
    {
        $this->publishedEvent([
            'title' => 'Campus Hackathon',
            'venue_name' => 'Main Hall',
        ]);
        $this->publishedEvent([
            'title' => 'Music Night',
            'venue_name' => 'Jakarta Convention Center',
        ]);

        $this->get('/events?q=hackathon')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 1)
                ->where('events.data.0.title', 'Campus Hackathon')
                ->where('filters.q', 'hackathon')
            );

        $this->get('/events?q=jakarta')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 1)
                ->where('events.data.0.title', 'Music Night')
            );
    }

    public function test_category_filter_matches_the_category_slug(): void
    {
        $music = Category::factory()->create(['slug' => 'music', 'name' => 'Music']);
        $technology = Category::factory()->create(['slug' => 'technology', 'name' => 'Technology']);

        $this->publishedEvent(['title' => 'Jazz Night', 'category_id' => $music->id]);
        $this->publishedEvent(['title' => 'Hackathon', 'category_id' => $technology->id]);

        $this->get('/events?category=music')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 1)
                ->where('events.data.0.title', 'Jazz Night')
                ->where('filters.category', 'music')
                ->has('categories', 2)
            );
    }

    public function test_unknown_category_returns_no_events(): void
    {
        $this->publishedEvent(['title' => 'Jazz Night']);

        $this->get('/events?category=does-not-exist')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('events.data', 0));
    }

    public function test_category_filter_only_lists_active_categories(): void
    {
        Category::factory()->create(['name' => 'Active Category', 'is_active' => true]);
        Category::factory()->create(['name' => 'Hidden Category', 'is_active' => false]);

        $this->get('/events')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('categories', 1)
                ->where('categories.0.name', 'Active Category')
            );
    }

    public function test_type_filter_matches_the_event_type(): void
    {
        $this->publishedEvent(['title' => 'In Person Event']);
        $this->publishedEvent([
            'title' => 'Online Event',
            'event_type' => EventType::Online,
            'online_url' => 'https://example.com/join',
            'venue_name' => null,
            'venue_address' => null,
        ]);

        $this->get('/events?type=online')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 1)
                ->where('events.data.0.title', 'Online Event')
                ->where('filters.type', 'online')
            );
    }

    public function test_date_range_filters_by_event_start_date(): void
    {
        $early = $this->publishedEvent([
            'title' => 'Early Event',
            'starts_at' => now()->addWeek(),
        ]);
        $this->publishedEvent([
            'title' => 'Late Event',
            'starts_at' => now()->addWeeks(6),
        ]);

        $from = $early->starts_at->copy()->startOfDay()->toDateString();
        $to = $early->starts_at->copy()->endOfDay()->toDateString();

        $this->get("/events?from={$from}&to={$to}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 1)
                ->where('events.data.0.title', 'Early Event')
                ->where('filters.from', $from)
                ->where('filters.to', $to)
            );
    }

    public function test_invalid_type_is_rejected(): void
    {
        $this->from('/events')
            ->get('/events?type=hybrid')
            ->assertRedirect('/events')
            ->assertSessionHasErrors('type');
    }

    public function test_to_date_must_not_be_before_the_from_date(): void
    {
        $this->from('/events')
            ->get('/events?from=2026-12-20&to=2026-12-10')
            ->assertRedirect('/events')
            ->assertSessionHasErrors('to');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function publishedEvent(array $attributes = []): Event
    {
        $startsAt = $attributes['starts_at'] ?? now()->addWeek();

        $attributes['starts_at'] = $startsAt;
        $attributes['ends_at'] = $attributes['ends_at'] ?? $startsAt->copy()->addHours(3);

        return Event::factory()->published()->create($attributes);
    }
}
