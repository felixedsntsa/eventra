<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_publish_a_complete_draft(): void
    {
        $user = $this->organizer();
        $event = $this->eventFor($user);

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/publish")
            ->assertRedirect("/organizer/events/{$event->id}/edit")
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Event published.');

        $event->refresh();

        $this->assertSame(EventStatus::Published, $event->status);
        $this->assertNotNull($event->published_at);
    }

    public function test_publish_requires_a_description(): void
    {
        $user = $this->organizer();
        $event = $this->eventFor($user, ['description' => null]);

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/publish")
            ->assertSessionHasErrors('description');

        $this->assertSame(EventStatus::Draft, $event->fresh()->status);

        $event->update(['description' => '   ']);

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/publish")
            ->assertSessionHasErrors('description');
    }

    public function test_publish_requires_a_non_blank_title(): void
    {
        $user = $this->organizer();
        $event = $this->eventFor($user, ['title' => '   ']);

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/publish")
            ->assertSessionHasErrors('title');

        $this->assertSame(EventStatus::Draft, $event->fresh()->status);
    }

    public function test_publish_requires_schedule_timezone_registration_window_and_capacity(): void
    {
        $user = $this->organizer();
        $event = $this->eventFor($user, [
            'starts_at' => null,
            'ends_at' => null,
            'timezone' => null,
            'registration_opens_at' => null,
            'registration_closes_at' => null,
            'capacity' => null,
        ]);

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/publish")
            ->assertSessionHasErrors([
                'starts_at',
                'ends_at',
                'timezone',
                'registration_opens_at',
                'registration_closes_at',
                'capacity',
            ]);

        $this->assertSame(EventStatus::Draft, $event->fresh()->status);
    }

    public function test_in_person_event_requires_venue_details(): void
    {
        $user = $this->organizer();
        $event = $this->eventFor($user, [
            'venue_name' => null,
            'venue_address' => null,
        ]);

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/publish")
            ->assertSessionHasErrors(['venue_name', 'venue_address']);
    }

    public function test_online_event_requires_a_joining_url(): void
    {
        $user = $this->organizer();
        $event = Event::factory()
            ->online()
            ->for($user->organizerProfile, 'organizerProfile')
            ->create(['online_url' => null]);

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/publish")
            ->assertSessionHasErrors('online_url');
    }

    public function test_another_organizer_cannot_publish_the_event(): void
    {
        $event = Event::factory()->create();
        $intruder = $this->organizer();

        $this->actingAs($intruder)
            ->post("/organizer/events/{$event->id}/publish")
            ->assertForbidden();

        $this->assertSame(EventStatus::Draft, $event->fresh()->status);
    }

    public function test_platform_admin_can_publish_any_event(): void
    {
        $event = Event::factory()->create();
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->post("/organizer/events/{$event->id}/publish")
            ->assertRedirect("/organizer/events/{$event->id}/edit");

        $this->assertSame(EventStatus::Published, $event->fresh()->status);
    }

    public function test_published_event_cannot_be_published_again(): void
    {
        $user = $this->organizer();
        $event = Event::factory()
            ->published()
            ->for($user->organizerProfile, 'organizerProfile')
            ->create();

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/publish")
            ->assertForbidden();
    }

    public function test_cancelled_event_cannot_be_published(): void
    {
        $user = $this->organizer();
        $event = $this->eventFor($user, [
            'status' => EventStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/publish")
            ->assertForbidden();
    }

    public function test_owner_can_cancel_a_published_event(): void
    {
        $user = $this->organizer();
        $event = Event::factory()
            ->published()
            ->for($user->organizerProfile, 'organizerProfile')
            ->create();
        $publishedAt = $event->published_at;

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/cancel")
            ->assertRedirect('/organizer/events')
            ->assertSessionHas('success', 'Event cancelled.');

        $event->refresh();

        $this->assertSame(EventStatus::Cancelled, $event->status);
        $this->assertNotNull($event->cancelled_at);
        $this->assertTrue($event->published_at->equalTo($publishedAt));
    }

    public function test_owner_can_cancel_a_draft_event(): void
    {
        $user = $this->organizer();
        $event = $this->eventFor($user);

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/cancel")
            ->assertRedirect('/organizer/events');

        $event->refresh();

        $this->assertSame(EventStatus::Cancelled, $event->status);
        $this->assertNull($event->published_at);
    }

    public function test_organizer_cancellation_records_the_actor_in_the_activity_log(): void
    {
        $user = $this->organizer();
        $event = Event::factory()
            ->published()
            ->for($user->organizerProfile, 'organizerProfile')
            ->create();

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/cancel")
            ->assertRedirect('/organizer/events');

        $log = ActivityLog::query()->sole();

        $this->assertSame($user->id, $log->actor_id);
        $this->assertSame($event->id, $log->event_id);
        $this->assertSame('event.cancelled', $log->action);
        $this->assertSame(Event::class, $log->subject_type);
        $this->assertSame($event->id, $log->subject_id);
        $this->assertSame('published', $log->metadata['previous_status']);
        $this->assertSame('cancelled', $log->metadata['status']);
        $this->assertArrayNotHasKey('reason', $log->metadata);
    }

    public function test_a_cancelled_event_cannot_be_cancelled_again(): void
    {
        $user = $this->organizer();
        $event = Event::factory()
            ->published()
            ->for($user->organizerProfile, 'organizerProfile')
            ->create();

        $this->actingAs($user)->post("/organizer/events/{$event->id}/cancel");

        $cancelledAt = $event->fresh()->cancelled_at;

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/cancel")
            ->assertForbidden();

        $event->refresh();

        $this->assertSame(EventStatus::Cancelled, $event->status);
        $this->assertTrue($event->cancelled_at->equalTo($cancelledAt));
    }

    public function test_another_organizer_cannot_cancel_the_event(): void
    {
        $event = Event::factory()->published()->create();
        $intruder = $this->organizer();

        $this->actingAs($intruder)
            ->post("/organizer/events/{$event->id}/cancel")
            ->assertForbidden();

        $this->assertSame(EventStatus::Published, $event->fresh()->status);
    }

    public function test_completed_event_cannot_be_cancelled(): void
    {
        $user = $this->organizer();
        $event = $this->eventFor($user, ['status' => EventStatus::Completed]);

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/cancel")
            ->assertForbidden();
    }

    public function test_guests_cannot_publish_or_cancel_events(): void
    {
        $event = Event::factory()->create();

        $this->post("/organizer/events/{$event->id}/publish")
            ->assertRedirect('/login');

        $this->post("/organizer/events/{$event->id}/cancel")
            ->assertRedirect('/login');
    }

    public function test_unverified_organizers_cannot_publish_events(): void
    {
        $user = User::factory()->unverified()->create();
        OrganizerProfile::factory()->for($user)->create();
        $event = $this->eventFor($user);

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/publish")
            ->assertRedirect('/email/verify');
    }

    private function organizer(): User
    {
        $user = User::factory()->create();
        OrganizerProfile::factory()->for($user)->create();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function eventFor(User $user, array $attributes = []): Event
    {
        return Event::factory()
            ->for($user->organizerProfile, 'organizerProfile')
            ->create($attributes);
    }
}
