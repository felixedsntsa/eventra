<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventStaff;
use App\Models\OrganizerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EventStaffAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizer_can_view_the_staff_page_for_their_event(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();
        $staffUser = User::factory()->create(['name' => 'Check-in Crew']);

        EventStaff::factory()->create([
            'event_id' => $event->id,
            'user_id' => $staffUser->id,
            'assigned_by' => $organizer->id,
        ]);

        $this->actingAs($organizer)
            ->get("/organizer/events/{$event->id}/staff")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/events/Staff')
                ->where('event.id', $event->id)
                ->where('event.title', $event->title)
                ->has('staff', 1)
                ->where('staff.0.name', 'Check-in Crew')
                ->where('staff.0.email', $staffUser->email)
            );
    }

    public function test_organizer_can_assign_an_existing_user_as_staff(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();
        $staffUser = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($organizer)
            ->post("/organizer/events/{$event->id}/staff", [
                'email' => $staffUser->email,
                'assigned_by' => $otherUser->id,
            ])
            ->assertRedirect("/organizer/events/{$event->id}/staff")
            ->assertSessionHas('success');

        $this->assertDatabaseHas('event_staff', [
            'event_id' => $event->id,
            'user_id' => $staffUser->id,
            'assigned_by' => $organizer->id,
        ]);
    }

    public function test_the_same_user_cannot_be_assigned_twice_to_one_event(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();
        $staffUser = User::factory()->create();

        EventStaff::factory()->create([
            'event_id' => $event->id,
            'user_id' => $staffUser->id,
            'assigned_by' => $organizer->id,
        ]);

        $this->actingAs($organizer)
            ->post("/organizer/events/{$event->id}/staff", ['email' => $staffUser->email])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('event_staff', 1);
    }

    public function test_assigning_an_unknown_email_is_rejected(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();

        $this->actingAs($organizer)
            ->post("/organizer/events/{$event->id}/staff", ['email' => 'missing@example.com'])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('event_staff', 0);
    }

    public function test_platform_admin_can_assign_staff_to_any_event(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $event = Event::factory()->create();
        $staffUser = User::factory()->create();

        $this->actingAs($admin)
            ->post("/organizer/events/{$event->id}/staff", ['email' => $staffUser->email])
            ->assertRedirect("/organizer/events/{$event->id}/staff");

        $this->assertDatabaseHas('event_staff', [
            'event_id' => $event->id,
            'user_id' => $staffUser->id,
            'assigned_by' => $admin->id,
        ]);
    }

    public function test_organizers_cannot_manage_staff_for_another_organizers_event(): void
    {
        $owner = $this->organizer();
        $otherOrganizer = $this->organizer();
        $event = Event::factory()->for($owner->organizerProfile, 'organizerProfile')->create();
        $staffUser = User::factory()->create();

        $assignment = EventStaff::factory()->create([
            'event_id' => $event->id,
            'user_id' => $staffUser->id,
            'assigned_by' => $owner->id,
        ]);

        $this->actingAs($otherOrganizer)
            ->get("/organizer/events/{$event->id}/staff")
            ->assertForbidden();

        $this->actingAs($otherOrganizer)
            ->post("/organizer/events/{$event->id}/staff", ['email' => $staffUser->email])
            ->assertForbidden();

        $this->actingAs($otherOrganizer)
            ->delete("/organizer/events/{$event->id}/staff/{$assignment->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('event_staff', ['id' => $assignment->id]);
        $this->assertDatabaseCount('event_staff', 1);
    }

    public function test_users_without_an_organizer_profile_cannot_manage_staff(): void
    {
        $event = Event::factory()->create();
        $staffUser = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get("/organizer/events/{$event->id}/staff")
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->post("/organizer/events/{$event->id}/staff", ['email' => $staffUser->email])
            ->assertForbidden();

        $this->assertDatabaseCount('event_staff', 0);
    }

    public function test_guests_cannot_assign_or_remove_staff(): void
    {
        $event = Event::factory()->create();
        $assignment = EventStaff::factory()->create(['event_id' => $event->id]);

        $this->get("/organizer/events/{$event->id}/staff")->assertRedirect('/login');
        $this->post("/organizer/events/{$event->id}/staff", ['email' => 'staff@example.com'])->assertRedirect('/login');
        $this->delete("/organizer/events/{$event->id}/staff/{$assignment->id}")->assertRedirect('/login');

        $this->assertDatabaseCount('event_staff', 1);
    }

    public function test_unverified_organizers_cannot_manage_staff(): void
    {
        $organizer = User::factory()->unverified()->create();
        OrganizerProfile::factory()->for($organizer)->create();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();
        $staffUser = User::factory()->create();

        $this->actingAs($organizer)
            ->get("/organizer/events/{$event->id}/staff")
            ->assertRedirect('/email/verify');

        $this->actingAs($organizer)
            ->post("/organizer/events/{$event->id}/staff", ['email' => $staffUser->email])
            ->assertRedirect('/email/verify');

        $this->assertDatabaseCount('event_staff', 0);
    }

    public function test_organizer_can_remove_a_staff_assignment(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();
        $assignment = EventStaff::factory()->create([
            'event_id' => $event->id,
            'assigned_by' => $organizer->id,
        ]);

        $this->actingAs($organizer)
            ->delete("/organizer/events/{$event->id}/staff/{$assignment->id}")
            ->assertRedirect("/organizer/events/{$event->id}/staff")
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('event_staff', ['id' => $assignment->id]);
        $this->assertDatabaseHas('users', ['id' => $assignment->user_id]);
    }

    public function test_an_assignment_cannot_be_removed_through_another_events_route(): void
    {
        $organizer = $this->organizer();
        $firstEvent = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();
        $secondEvent = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();
        $assignment = EventStaff::factory()->create([
            'event_id' => $secondEvent->id,
            'assigned_by' => $organizer->id,
        ]);

        $this->actingAs($organizer)
            ->delete("/organizer/events/{$firstEvent->id}/staff/{$assignment->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('event_staff', ['id' => $assignment->id]);
    }

    public function test_staff_management_routes_return_not_found_for_an_unknown_event(): void
    {
        $organizer = $this->organizer();
        $missingId = 999999;

        $this->actingAs($organizer)->get("/organizer/events/{$missingId}/staff")->assertNotFound();
        $this->actingAs($organizer)
            ->post("/organizer/events/{$missingId}/staff", ['email' => 'staff@example.com'])
            ->assertNotFound();
    }

    private function organizer(): User
    {
        $user = User::factory()->create();
        OrganizerProfile::factory()->for($user)->create();

        return $user;
    }
}
