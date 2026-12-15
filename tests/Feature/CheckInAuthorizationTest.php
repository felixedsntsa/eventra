<?php

namespace Tests\Feature;

use App\Actions\Tickets\TicketToken;
use App\Models\Event;
use App\Models\EventStaff;
use App\Models\OrganizerProfile;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckInAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_assigned_to_another_event_cannot_check_in_this_event(): void
    {
        $ownerA = $this->organizer();
        $eventA = $this->eventFor($ownerA);
        $ownerB = $this->organizer();
        $eventB = $this->eventFor($ownerB);
        $staff = User::factory()->create();
        $this->assignStaff($eventA, $staff, $ownerA);
        [$ticketB, $tokenB] = $this->issueTicketFor($eventB);

        $this->actingAs($staff)
            ->get("/organizer/events/{$eventA->id}/check-in")
            ->assertOk();

        $this->actingAs($staff)
            ->get("/organizer/events/{$eventB->id}/check-in")
            ->assertForbidden();

        $this->actingAs($staff)
            ->post("/organizer/events/{$eventB->id}/check-in", ['code' => $tokenB])
            ->assertForbidden();

        $this->assertDatabaseCount('check_ins', 0);
        $this->assertSame('valid', $ticketB->fresh()->status->value);
    }

    public function test_an_organizer_cannot_check_in_another_organizers_event_by_swapping_the_route_id(): void
    {
        $intruder = $this->organizer();
        $owner = $this->organizer();
        $event = $this->eventFor($owner);
        [$ticket, $token] = $this->issueTicketFor($event);

        $this->actingAs($intruder)
            ->get("/organizer/events/{$event->id}/check-in")
            ->assertForbidden();

        $this->actingAs($intruder)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertForbidden();

        $this->assertDatabaseCount('check_ins', 0);
        $this->assertSame('valid', $ticket->fresh()->status->value);
    }

    public function test_an_authenticated_user_without_any_assignment_is_forbidden(): void
    {
        $event = Event::factory()->create();
        [$ticket, $token] = $this->issueTicketFor($event);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get("/organizer/events/{$event->id}/check-in")
            ->assertForbidden();

        $this->actingAs($user)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertForbidden();

        $this->assertDatabaseCount('check_ins', 0);
        $this->assertSame('valid', $ticket->fresh()->status->value);
    }

    public function test_staff_assignment_does_not_grant_staff_management_access(): void
    {
        $owner = $this->organizer();
        $event = $this->eventFor($owner);
        $staff = User::factory()->create();
        $this->assignStaff($event, $staff, $owner);
        $otherUser = User::factory()->create();

        $this->actingAs($staff)
            ->get("/organizer/events/{$event->id}/staff")
            ->assertForbidden();

        $this->actingAs($staff)
            ->post("/organizer/events/{$event->id}/staff", ['email' => $otherUser->email])
            ->assertForbidden();

        $this->assertDatabaseMissing('event_staff', [
            'event_id' => $event->id,
            'user_id' => $otherUser->id,
        ]);
    }

    public function test_platform_admin_can_check_in_a_ticket(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $event = Event::factory()->create();
        [$ticket, $token] = $this->issueTicketFor($event);

        $this->actingAs($admin)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertRedirect("/organizer/events/{$event->id}/check-in")
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'valid');

        $this->assertDatabaseHas('check_ins', [
            'ticket_id' => $ticket->id,
            'event_id' => $event->id,
            'checked_in_by' => $admin->id,
        ]);
    }

    private function assignStaff(Event $event, User $staff, User $assignedBy): EventStaff
    {
        return EventStaff::factory()->create([
            'event_id' => $event->id,
            'user_id' => $staff->id,
            'assigned_by' => $assignedBy->id,
        ]);
    }

    private function organizer(): User
    {
        $user = User::factory()->create();
        OrganizerProfile::factory()->for($user)->create();

        return $user;
    }

    private function eventFor(User $organizer): Event
    {
        return Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();
    }

    /**
     * @return array{0: Ticket, 1: string}
     */
    private function issueTicketFor(Event $event): array
    {
        $registration = Registration::factory()->create(['event_id' => $event->id]);
        $ticket = Ticket::factory()->create(['registration_id' => $registration->id]);

        return [
            $ticket,
            app(TicketToken::class)->render($ticket),
        ];
    }
}
