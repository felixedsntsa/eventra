<?php

namespace Tests\Feature;

use App\Actions\CheckIn\CheckInTicket;
use App\Actions\Tickets\TicketToken;
use App\Models\Event;
use App\Models\EventStaff;
use App\Models\OrganizerProfile;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CheckInPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizer_can_open_the_check_in_console(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();
        [, $token] = $this->issueTicketFor($event);

        app(CheckInTicket::class)->handle($event, $organizer, $token);

        $this->actingAs($organizer)
            ->get("/organizer/events/{$event->id}/check-in")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/events/CheckIn')
                ->where('event.id', $event->id)
                ->where('event.checked_in_count', 1)
                ->where('checkInResult', null)
            );
    }

    public function test_assigned_staff_can_open_the_console_and_check_in_a_ticket(): void
    {
        $owner = $this->organizer();
        $event = Event::factory()->for($owner->organizerProfile, 'organizerProfile')->create();
        $staff = User::factory()->create();
        $this->assignStaff($event, $staff, $owner);
        [$ticket, $token] = $this->issueTicketFor($event);

        $this->actingAs($staff)
            ->get("/organizer/events/{$event->id}/check-in")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/events/CheckIn')
                ->where('event.id', $event->id)
            );

        $this->actingAs($staff)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertRedirect("/organizer/events/{$event->id}/check-in")
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'valid');

        $this->assertDatabaseHas('check_ins', [
            'ticket_id' => $ticket->id,
            'checked_in_by' => $staff->id,
            'method' => 'qr',
        ]);

        $this->actingAs($staff)
            ->get("/organizer/events/{$event->id}/check-in")
            ->assertInertia(fn (Assert $page) => $page
                ->where('checkInResult.outcome', 'valid')
                ->where('checkInResult.reference', $ticket->public_reference)
                ->where('checkInResult.attendee_name', $ticket->registration->attendee->name)
            );
    }

    public function test_staff_cannot_open_or_check_in_an_unassigned_event(): void
    {
        $owner = $this->organizer();
        $event = Event::factory()->for($owner->organizerProfile, 'organizerProfile')->create();
        $staff = User::factory()->create();
        [, $token] = $this->issueTicketFor($event);

        $this->actingAs($staff)
            ->get("/organizer/events/{$event->id}/check-in")
            ->assertForbidden();

        $this->actingAs($staff)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertForbidden();

        $this->assertDatabaseCount('check_ins', 0);
    }

    public function test_staff_with_an_assignment_cannot_open_the_event_editor(): void
    {
        $owner = $this->organizer();
        $event = Event::factory()->for($owner->organizerProfile, 'organizerProfile')->create();
        $staff = User::factory()->create();
        $this->assignStaff($event, $staff, $owner);

        $this->actingAs($staff)
            ->get("/organizer/events/{$event->id}/edit")
            ->assertForbidden();
    }

    public function test_another_organizer_cannot_open_the_check_in_console(): void
    {
        $owner = $this->organizer();
        $otherOrganizer = $this->organizer();
        $event = Event::factory()->for($owner->organizerProfile, 'organizerProfile')->create();
        [, $token] = $this->issueTicketFor($event);

        $this->actingAs($otherOrganizer)
            ->get("/organizer/events/{$event->id}/check-in")
            ->assertForbidden();

        $this->actingAs($otherOrganizer)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertForbidden();
    }

    public function test_platform_admin_can_open_the_check_in_console(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $event = Event::factory()->create();

        $this->actingAs($admin)
            ->get("/organizer/events/{$event->id}/check-in")
            ->assertOk();
    }

    public function test_guests_and_unverified_staff_cannot_access_check_in(): void
    {
        $owner = $this->organizer();
        $event = Event::factory()->for($owner->organizerProfile, 'organizerProfile')->create();
        $unverifiedStaff = User::factory()->unverified()->create();
        $this->assignStaff($event, $unverifiedStaff, $owner);

        $this->get("/organizer/events/{$event->id}/check-in")->assertRedirect('/login');
        $this->post("/organizer/events/{$event->id}/check-in", ['code' => 'anything'])->assertRedirect('/login');

        $this->actingAs($unverifiedStaff)
            ->get("/organizer/events/{$event->id}/check-in")
            ->assertRedirect('/email/verify');
    }

    public function test_manual_public_reference_check_in_records_the_manual_method(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();
        [$ticket] = $this->issueTicketFor($event);

        $this->actingAs($organizer)
            ->post("/organizer/events/{$event->id}/check-in", [
                'code' => strtolower($ticket->public_reference),
            ])
            ->assertRedirect("/organizer/events/{$event->id}/check-in")
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'valid'
                && $result['method_label'] === 'Manual entry');

        $this->assertDatabaseHas('check_ins', [
            'ticket_id' => $ticket->id,
            'method' => 'manual',
        ]);
    }

    public function test_an_invalid_code_returns_an_invalid_result_without_a_check_in(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();

        $this->actingAs($organizer)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => 'not-a-real-code'])
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'invalid');

        $this->assertDatabaseCount('check_ins', 0);
    }

    public function test_a_wrong_event_ticket_hides_the_other_tickets_details(): void
    {
        $owner = $this->organizer();
        $scannedEvent = Event::factory()->for($owner->organizerProfile, 'organizerProfile')->create();
        $staff = User::factory()->create();
        $this->assignStaff($scannedEvent, $staff, $owner);
        $otherEvent = Event::factory()->create();
        [, $token] = $this->issueTicketFor($otherEvent);

        $this->actingAs($staff)
            ->post("/organizer/events/{$scannedEvent->id}/check-in", ['code' => $token])
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'wrong_event'
                && $result['reference'] === null
                && $result['attendee_name'] === null);

        $this->assertDatabaseCount('check_ins', 0);
    }

    public function test_a_duplicate_scan_returns_already_checked_in_and_keeps_one_audit_row(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();
        [, $token] = $this->issueTicketFor($event);

        $this->actingAs($organizer)->post("/organizer/events/{$event->id}/check-in", ['code' => $token]);

        $this->actingAs($organizer)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'already_checked_in');

        $this->assertDatabaseCount('check_ins', 1);
    }

    public function test_check_in_routes_return_not_found_for_an_unknown_event(): void
    {
        $organizer = $this->organizer();
        $missingId = 999999;

        $this->actingAs($organizer)->get("/organizer/events/{$missingId}/check-in")->assertNotFound();
        $this->actingAs($organizer)
            ->post("/organizer/events/{$missingId}/check-in", ['code' => 'anything'])
            ->assertNotFound();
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
