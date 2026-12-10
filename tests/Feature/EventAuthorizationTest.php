<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_update_events(): void
    {
        $event = Event::factory()->create(['title' => 'Original Title']);

        $this->put("/organizer/events/{$event->id}", $this->payload(['title' => 'Hijacked']))
            ->assertRedirect('/login');

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Original Title',
        ]);
    }

    public function test_users_without_an_organizer_profile_cannot_update_events(): void
    {
        $event = Event::factory()->create(['title' => 'Original Title']);

        $this->actingAs(User::factory()->create())
            ->put("/organizer/events/{$event->id}", $this->payload(['title' => 'Hijacked']))
            ->assertForbidden();

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Original Title',
        ]);
    }

    public function test_unverified_organizers_cannot_update_or_cancel_events(): void
    {
        $user = User::factory()->unverified()->create();
        OrganizerProfile::factory()->for($user)->create();
        $event = Event::factory()->for($user->organizerProfile, 'organizerProfile')->create();

        $this->actingAs($user)
            ->put("/organizer/events/{$event->id}", $this->payload(['title' => 'Hijacked']))
            ->assertRedirect('/email/verify');

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/cancel")
            ->assertRedirect('/email/verify');

        $this->assertSame(EventStatus::Draft, $event->fresh()->status);
        $this->assertNotSame('Hijacked', $event->fresh()->title);
    }

    public function test_event_routes_return_not_found_for_an_unknown_id(): void
    {
        $user = $this->organizer();
        $missingId = 999999;

        $this->actingAs($user)->get("/organizer/events/{$missingId}/edit")->assertNotFound();
        $this->actingAs($user)->put("/organizer/events/{$missingId}", $this->payload())->assertNotFound();
        $this->actingAs($user)->post("/organizer/events/{$missingId}/publish")->assertNotFound();
        $this->actingAs($user)->post("/organizer/events/{$missingId}/cancel")->assertNotFound();
    }

    public function test_owner_can_update_a_published_event_without_changing_its_status(): void
    {
        $user = $this->organizer();
        $event = Event::factory()
            ->published()
            ->for($user->organizerProfile, 'organizerProfile')
            ->create(['title' => 'Original Title']);
        $publishedAt = $event->published_at;

        $this->actingAs($user)
            ->put("/organizer/events/{$event->id}", $this->payload(['title' => 'Updated Title']))
            ->assertRedirect("/organizer/events/{$event->id}/edit");

        $event->refresh();

        $this->assertSame('Updated Title', $event->title);
        $this->assertSame(EventStatus::Published, $event->status);
        $this->assertTrue($event->published_at->equalTo($publishedAt));
    }

    public function test_owner_cannot_update_a_completed_event(): void
    {
        $user = $this->organizer();
        $event = Event::factory()
            ->for($user->organizerProfile, 'organizerProfile')
            ->create([
                'title' => 'Finished Event',
                'status' => EventStatus::Completed,
            ]);

        $this->actingAs($user)
            ->put("/organizer/events/{$event->id}", $this->payload(['title' => 'Edited']))
            ->assertForbidden();

        $this->assertSame('Finished Event', $event->fresh()->title);
    }

    public function test_platform_admin_can_cancel_any_published_event(): void
    {
        $event = Event::factory()->published()->create();
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->post("/organizer/events/{$event->id}/cancel")
            ->assertRedirect('/organizer/events');

        $event->refresh();

        $this->assertSame(EventStatus::Cancelled, $event->status);
        $this->assertNotNull($event->cancelled_at);
    }

    public function test_platform_admin_cannot_cancel_a_completed_event(): void
    {
        $event = Event::factory()->published()->create(['status' => EventStatus::Completed]);
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->post("/organizer/events/{$event->id}/cancel")
            ->assertForbidden();

        $this->assertSame(EventStatus::Completed, $event->fresh()->status);
    }

    public function test_platform_admin_cannot_publish_a_completed_event(): void
    {
        $event = Event::factory()->published()->create(['status' => EventStatus::Completed]);
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->post("/organizer/events/{$event->id}/publish")
            ->assertForbidden();

        $this->assertSame(EventStatus::Completed, $event->fresh()->status);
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
