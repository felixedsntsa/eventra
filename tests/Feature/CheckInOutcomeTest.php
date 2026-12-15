<?php

namespace Tests\Feature;

use App\Actions\Tickets\TicketToken;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Models\Event;
use App\Models\EventStaff;
use App\Models\OrganizerProfile;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckInOutcomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_revoked_ticket_is_rejected_over_http_without_an_audit_row(): void
    {
        $organizer = $this->organizer();
        $event = $this->eventFor($organizer);
        [$ticket, $token] = $this->issueTicketFor($event, ['status' => TicketStatus::Revoked]);

        $this->actingAs($organizer)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'revoked');

        $this->assertSame('revoked', $ticket->fresh()->status->value);
        $this->assertDatabaseCount('check_ins', 0);
    }

    public function test_a_cancelled_registration_is_rejected_over_http_without_an_audit_row(): void
    {
        $organizer = $this->organizer();
        $event = $this->eventFor($organizer);
        [$ticket, $token] = $this->issueTicketFor($event, [], [
            'status' => RegistrationStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        $this->actingAs($organizer)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'cancelled');

        $this->assertSame('valid', $ticket->fresh()->status->value);
        $this->assertDatabaseCount('check_ins', 0);
    }

    public function test_a_tampered_qr_token_is_invalid_and_writes_no_audit_row(): void
    {
        $organizer = $this->organizer();
        $event = $this->eventFor($organizer);
        [, $token] = $this->issueTicketFor($event);

        $tampered = substr($token, 0, -1).($token[-1] === 'A' ? 'B' : 'A');

        $this->actingAs($organizer)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $tampered])
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'invalid');

        $this->assertDatabaseCount('check_ins', 0);
    }

    public function test_a_manual_reference_from_another_event_is_rejected_without_leaking_details(): void
    {
        $scannedEvent = Event::factory()->create();
        $otherEvent = Event::factory()->create();
        $staff = User::factory()->create();
        $this->assignStaff($scannedEvent, $staff);
        [$foreignTicket] = $this->issueTicketFor($otherEvent);

        $this->actingAs($staff)
            ->post("/organizer/events/{$scannedEvent->id}/check-in", [
                'code' => strtolower($foreignTicket->public_reference),
            ])
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'wrong_event'
                && $result['reference'] === null
                && $result['attendee_name'] === null
                && $result['method_label'] === null
                && $result['checked_in_at_display'] === null);

        $this->assertSame('valid', $foreignTicket->fresh()->status->value);
        $this->assertDatabaseCount('check_ins', 0);
    }

    public function test_a_second_staff_scan_keeps_the_original_actor_and_timestamp(): void
    {
        $owner = $this->organizer();
        $event = $this->eventFor($owner);
        $firstStaff = User::factory()->create();
        $secondStaff = User::factory()->create();
        $this->assignStaff($event, $firstStaff);
        $this->assignStaff($event, $secondStaff);
        [$ticket, $token] = $this->issueTicketFor($event);

        $this->actingAs($firstStaff)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'valid');

        $originalCheckedInAt = $ticket->fresh()->checked_in_at;

        $this->actingAs($secondStaff)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'already_checked_in'
                && $result['reference'] === $ticket->public_reference
                && $result['attendee_name'] === $ticket->registration->attendee->name
                && $result['method_label'] === 'QR scan'
                && $result['checked_in_at_display'] !== null);

        $this->assertDatabaseCount('check_ins', 1);
        $this->assertDatabaseHas('check_ins', [
            'ticket_id' => $ticket->id,
            'checked_in_by' => $firstStaff->id,
        ]);
        $this->assertTrue($originalCheckedInAt->equalTo($ticket->fresh()->checked_in_at));
    }

    public function test_the_request_cannot_override_persisted_check_in_state(): void
    {
        $organizer = $this->organizer();
        $event = $this->eventFor($organizer);
        [$ticket, $token] = $this->issueTicketFor($event);
        $otherUser = User::factory()->create();

        $this->actingAs($organizer)
            ->post("/organizer/events/{$event->id}/check-in", [
                'code' => $token,
                'status' => 'revoked',
                'method' => 'manual',
                'checked_in_by' => $otherUser->id,
                'checked_in_at' => now()->subDay()->toDateTimeString(),
            ])
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'valid');

        $this->assertSame('checked_in', $ticket->fresh()->status->value);
        $this->assertDatabaseHas('check_ins', [
            'ticket_id' => $ticket->id,
            'checked_in_by' => $organizer->id,
            'method' => 'qr',
        ]);
    }

    private function assignStaff(Event $event, User $staff): EventStaff
    {
        return EventStaff::factory()->create([
            'event_id' => $event->id,
            'user_id' => $staff->id,
            'assigned_by' => $event->organizerProfile->user_id,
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
     * @param  array<string, mixed>  $ticketAttributes
     * @param  array<string, mixed>  $registrationAttributes
     * @return array{0: Ticket, 1: string}
     */
    private function issueTicketFor(
        Event $event,
        array $ticketAttributes = [],
        array $registrationAttributes = [],
    ): array {
        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            ...$registrationAttributes,
        ]);

        $ticket = Ticket::factory()->create([
            'registration_id' => $registration->id,
            ...$ticketAttributes,
        ]);

        return [
            $ticket,
            app(TicketToken::class)->render($ticket),
        ];
    }
}
