<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Category;
use App\Models\Event;
use App\Models\OrganizerProfile;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_factory_creates_a_draft_with_casts_and_relationships(): void
    {
        $event = Event::factory()->create();

        $this->assertSame(EventStatus::Draft, $event->status);
        $this->assertSame(EventType::InPerson, $event->event_type);
        $this->assertIsInt($event->capacity);
        $this->assertInstanceOf(OrganizerProfile::class, $event->organizerProfile);
        $this->assertInstanceOf(Category::class, $event->category);
        $this->assertTrue($event->starts_at->lessThan($event->ends_at));
    }

    public function test_published_state_sets_status_and_timestamp(): void
    {
        $event = Event::factory()->published()->create();

        $this->assertSame(EventStatus::Published, $event->status);
        $this->assertNotNull($event->published_at);
    }

    public function test_ownership_and_lifecycle_fields_are_not_mass_assignable(): void
    {
        $event = new Event;

        $this->assertFalse($event->isFillable('organizer_profile_id'));
        $this->assertFalse($event->isFillable('status'));
        $this->assertFalse($event->isFillable('published_at'));
        $this->assertFalse($event->isFillable('cancelled_at'));
    }

    public function test_slug_must_be_unique(): void
    {
        Event::factory()->create(['slug' => 'duplicate-slug']);

        $this->expectException(QueryException::class);

        Event::factory()->create(['slug' => 'duplicate-slug']);
    }

    public function test_event_must_end_after_it_starts(): void
    {
        $this->expectException(QueryException::class);

        Event::factory()->create([
            'starts_at' => now()->addWeek(),
            'ends_at' => now()->addWeek()->subHour(),
        ]);
    }

    public function test_capacity_must_be_positive(): void
    {
        $this->expectException(QueryException::class);

        Event::factory()->create(['capacity' => 0]);
    }

    public function test_registration_window_must_not_close_before_it_opens(): void
    {
        $this->expectException(QueryException::class);

        Event::factory()->create([
            'registration_opens_at' => now()->addWeek(),
            'registration_closes_at' => now()->addDays(3),
        ]);
    }

    public function test_status_check_constraint_rejects_unknown_values(): void
    {
        $event = Event::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('events')
            ->where('id', $event->id)
            ->update(['status' => 'archived']);
    }

    public function test_deleting_an_organizer_deletes_their_events(): void
    {
        $organizer = OrganizerProfile::factory()->create();
        $event = Event::factory()->for($organizer, 'organizerProfile')->create();

        $organizer->delete();

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    public function test_deleting_a_category_keeps_events_and_clears_the_reference(): void
    {
        $category = Category::factory()->create();
        $event = Event::factory()->for($category)->create();

        $category->delete();

        $this->assertNull($event->fresh()->category_id);
    }
}
