<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizerEventManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_organizer_can_create_a_draft_event(): void
    {
        $user = $this->organizer();
        $category = Category::factory()->create();

        $response = $this->actingAs($user)
            ->post('/organizer/events', $this->payload(['category_id' => $category->id]));

        $event = Event::firstOrFail();
        $response->assertRedirect("/organizer/events/{$event->id}/edit");

        $this->assertSame($user->organizerProfile->id, $event->organizer_profile_id);
        $this->assertSame(EventStatus::Draft, $event->status);
        $this->assertSame('campus-hackathon', $event->slug);
        $this->assertSame($category->id, $event->category_id);
        $this->assertSame(100, $event->capacity);
    }

    public function test_generated_slugs_are_made_unique(): void
    {
        $user = $this->organizer();
        Event::factory()->create(['slug' => 'campus-hackathon']);

        $response = $this->actingAs($user)
            ->post('/organizer/events', $this->payload());

        $event = Event::query()
            ->where('organizer_profile_id', $user->organizerProfile->id)
            ->firstOrFail();

        $response->assertRedirect("/organizer/events/{$event->id}/edit");

        $this->assertDatabaseHas('events', [
            'organizer_profile_id' => $user->organizerProfile->id,
            'slug' => 'campus-hackathon-2',
        ]);
    }

    public function test_organizer_can_provide_a_custom_slug(): void
    {
        $user = $this->organizer();

        $response = $this->actingAs($user)
            ->post('/organizer/events', $this->payload(['slug' => 'my-hackathon']));

        $event = Event::where('slug', 'my-hackathon')->firstOrFail();
        $response->assertRedirect("/organizer/events/{$event->id}/edit");

        $this->assertDatabaseHas('events', ['slug' => 'my-hackathon']);
    }

    public function test_slug_must_be_unique(): void
    {
        $user = $this->organizer();
        Event::factory()->create(['slug' => 'taken-slug']);

        $this->actingAs($user)
            ->post('/organizer/events', $this->payload(['slug' => 'taken-slug']))
            ->assertSessionHasErrors('slug');

        $this->assertDatabaseCount('events', 1);
    }

    public function test_ownership_and_status_cannot_be_forged_through_the_request(): void
    {
        $user = $this->organizer();
        $otherOrganizer = OrganizerProfile::factory()->create();

        $response = $this->actingAs($user)
            ->post('/organizer/events', $this->payload([
                'organizer_profile_id' => $otherOrganizer->id,
                'status' => 'published',
                'published_at' => now()->toDateTimeString(),
                'cancelled_at' => now()->toDateTimeString(),
            ]));

        $event = Event::firstOrFail();
        $response->assertRedirect("/organizer/events/{$event->id}/edit");

        $this->assertSame($user->organizerProfile->id, $event->organizer_profile_id);
        $this->assertSame(EventStatus::Draft, $event->status);
        $this->assertNull($event->published_at);
        $this->assertNull($event->cancelled_at);
    }

    public function test_draft_schedule_must_end_after_it_starts(): void
    {
        $user = $this->organizer();
        $startsAt = now()->addWeeks(2);

        $this->actingAs($user)
            ->post('/organizer/events', $this->payload([
                'starts_at' => $startsAt->toDateTimeString(),
                'ends_at' => $startsAt->copy()->subHour()->toDateTimeString(),
            ]))
            ->assertSessionHasErrors('ends_at');

        $this->assertDatabaseCount('events', 0);
    }

    public function test_registration_window_must_not_close_before_it_opens(): void
    {
        $user = $this->organizer();

        $this->actingAs($user)
            ->post('/organizer/events', $this->payload([
                'registration_opens_at' => now()->addWeeks(2)->toDateTimeString(),
                'registration_closes_at' => now()->addWeek()->toDateTimeString(),
            ]))
            ->assertSessionHasErrors('registration_closes_at');

        $this->assertDatabaseCount('events', 0);
    }

    public function test_invalid_event_type_capacity_and_timezone_are_rejected(): void
    {
        $user = $this->organizer();

        $this->actingAs($user)
            ->post('/organizer/events', $this->payload(['event_type' => 'hybrid']))
            ->assertSessionHasErrors('event_type');

        $this->actingAs($user)
            ->post('/organizer/events', $this->payload(['capacity' => 0]))
            ->assertSessionHasErrors('capacity');

        $this->actingAs($user)
            ->post('/organizer/events', $this->payload(['timezone' => 'Mars/Olympus']))
            ->assertSessionHasErrors('timezone');

        $this->assertDatabaseCount('events', 0);
    }

    public function test_users_without_an_organizer_profile_cannot_create_events(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/organizer/events', $this->payload())
            ->assertForbidden();
    }

    public function test_guests_cannot_create_events(): void
    {
        $this->post('/organizer/events', $this->payload())
            ->assertRedirect('/login');
    }

    public function test_unverified_organizers_cannot_create_events(): void
    {
        $user = User::factory()->unverified()->create();
        OrganizerProfile::factory()->for($user)->create();

        $this->actingAs($user)
            ->post('/organizer/events', $this->payload())
            ->assertRedirect('/email/verify');
    }

    public function test_owner_can_update_their_event_without_forging_ownership_or_status(): void
    {
        $user = $this->organizer();
        $event = Event::factory()->for($user->organizerProfile, 'organizerProfile')->create([
            'title' => 'Old Title',
            'slug' => 'old-title',
        ]);
        $otherOrganizer = OrganizerProfile::factory()->create();

        $this->actingAs($user)
            ->put("/organizer/events/{$event->id}", $this->payload([
                'title' => 'New Title',
                'capacity' => 250,
                'organizer_profile_id' => $otherOrganizer->id,
                'status' => 'cancelled',
                'published_at' => now()->toDateTimeString(),
                'cancelled_at' => now()->toDateTimeString(),
            ]))
            ->assertRedirect("/organizer/events/{$event->id}/edit");

        $event->refresh();

        $this->assertSame('New Title', $event->title);
        $this->assertSame(250, $event->capacity);
        $this->assertSame($user->organizerProfile->id, $event->organizer_profile_id);
        $this->assertSame(EventStatus::Draft, $event->status);
        $this->assertNull($event->published_at);
        $this->assertNull($event->cancelled_at);
    }

    public function test_another_organizer_cannot_update_the_event(): void
    {
        $event = Event::factory()->create(['title' => 'Original Title']);
        $intruder = $this->organizer();

        $this->actingAs($intruder)
            ->put("/organizer/events/{$event->id}", $this->payload(['title' => 'Hijacked']))
            ->assertForbidden();

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Original Title',
        ]);
    }

    public function test_platform_admin_can_update_any_event(): void
    {
        $event = Event::factory()->create(['title' => 'Original Title']);
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->put("/organizer/events/{$event->id}", $this->payload(['title' => 'Moderated Title']))
            ->assertRedirect("/organizer/events/{$event->id}/edit");

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Moderated Title',
        ]);
    }

    public function test_owner_cannot_update_a_cancelled_event(): void
    {
        $user = $this->organizer();
        $event = Event::factory()->for($user->organizerProfile, 'organizerProfile')->create([
            'status' => EventStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        $this->actingAs($user)
            ->put("/organizer/events/{$event->id}", $this->payload(['title' => 'Edited']))
            ->assertForbidden();
    }

    public function test_update_slug_ignores_the_current_event_but_still_requires_uniqueness(): void
    {
        $user = $this->organizer();
        $event = Event::factory()->for($user->organizerProfile, 'organizerProfile')->create([
            'slug' => 'original-slug',
        ]);
        Event::factory()->create(['slug' => 'taken-slug']);

        $this->actingAs($user)
            ->put("/organizer/events/{$event->id}", $this->payload(['slug' => 'taken-slug']))
            ->assertSessionHasErrors('slug');

        $this->actingAs($user)
            ->put("/organizer/events/{$event->id}", $this->payload(['slug' => 'updated-slug']))
            ->assertRedirect("/organizer/events/{$event->id}/edit");

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'slug' => 'updated-slug',
        ]);
    }

    public function test_datetime_inputs_are_converted_from_the_event_timezone_to_utc(): void
    {
        $user = $this->organizer();

        $response = $this->actingAs($user)->post('/organizer/events', $this->payload([
            'timezone' => 'Asia/Jakarta',
            'starts_at' => '2026-12-20T10:00',
            'ends_at' => '2026-12-20T18:00',
            'registration_opens_at' => '2026-12-01T09:00',
            'registration_closes_at' => '2026-12-19T23:00',
        ]));

        $event = Event::firstOrFail();
        $response->assertRedirect("/organizer/events/{$event->id}/edit");

        $this->assertSame('2026-12-20 03:00:00', $event->starts_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-20 11:00:00', $event->ends_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-01 02:00:00', $event->registration_opens_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-19 16:00:00', $event->registration_closes_at->utc()->format('Y-m-d H:i:s'));
    }

    private function organizer(): User
    {
        $user = User::factory()->create();
        OrganizerProfile::factory()->for($user)->create();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        $startsAt = now()->addWeeks(2);

        return array_merge([
            'title' => 'Campus Hackathon',
            'summary' => 'Build something useful in a day.',
            'description' => 'A one-day student hackathon.',
            'category_id' => Category::factory()->create()->id,
            'event_type' => 'in_person',
            'venue_name' => 'Main Hall',
            'venue_address' => '1 Campus Road',
            'starts_at' => $startsAt->toDateTimeString(),
            'ends_at' => $startsAt->copy()->addHours(8)->toDateTimeString(),
            'timezone' => 'Asia/Jakarta',
            'registration_opens_at' => now()->addWeek()->toDateTimeString(),
            'registration_closes_at' => $startsAt->copy()->subDay()->toDateTimeString(),
            'capacity' => 100,
        ], $overrides);
    }
}
