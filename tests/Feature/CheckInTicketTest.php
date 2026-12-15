<?php

namespace Tests\Feature;

use App\Actions\CheckIn\CheckInTicket;
use App\Actions\Tickets\TicketToken;
use App\Enums\CheckInMethod;
use App\Enums\TicketVerificationOutcome;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckInTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_valid_ticket_is_checked_in_and_audited(): void
    {
        $event = Event::factory()->create();
        $actor = User::factory()->create();
        [$ticket, $token] = $this->issueTicketFor($event);

        $result = app(CheckInTicket::class)->handle($event, $actor, $token);

        $this->assertSame(TicketVerificationOutcome::Valid, $result['outcome']);
        $this->assertNotNull($result['check_in']);
        $this->assertSame($actor->id, $result['check_in']->checked_in_by);
        $this->assertSame(CheckInMethod::Qr, $result['check_in']->method);

        $ticket->refresh();

        $this->assertSame('checked_in', $ticket->status->value);
        $this->assertNotNull($ticket->checked_in_at);
        $this->assertTrue($ticket->checked_in_at->equalTo($result['check_in']->checked_in_at));

        $this->assertDatabaseHas('check_ins', [
            'ticket_id' => $ticket->id,
            'event_id' => $event->id,
            'checked_in_by' => $actor->id,
            'method' => 'qr',
        ]);
    }

    public function test_a_duplicate_scan_returns_already_checked_in_without_a_second_record(): void
    {
        $event = Event::factory()->create();
        $actor = User::factory()->create();
        [$ticket, $token] = $this->issueTicketFor($event);
        $checkInTicket = app(CheckInTicket::class);

        $first = $checkInTicket->handle($event, $actor, $token);
        $firstCheckedInAt = $ticket->fresh()->checked_in_at;

        $second = $checkInTicket->handle($event, $actor, $token);

        $this->assertSame(TicketVerificationOutcome::Valid, $first['outcome']);
        $this->assertSame(TicketVerificationOutcome::AlreadyCheckedIn, $second['outcome']);
        $this->assertNull($second['check_in']);
        $this->assertDatabaseCount('check_ins', 1);
        $this->assertTrue($firstCheckedInAt->equalTo($ticket->fresh()->checked_in_at));
    }

    public function test_a_manual_check_in_records_the_manual_method(): void
    {
        $event = Event::factory()->create();
        $actor = User::factory()->create();
        [, $token] = $this->issueTicketFor($event);

        $result = app(CheckInTicket::class)->handle($event, $actor, $token, CheckInMethod::Manual);

        $this->assertSame(TicketVerificationOutcome::Valid, $result['outcome']);
        $this->assertSame(CheckInMethod::Manual, $result['check_in']?->method);
        $this->assertDatabaseHas('check_ins', ['method' => 'manual']);
    }

    public function test_a_public_reference_can_be_used_for_manual_fallback(): void
    {
        $event = Event::factory()->create();
        $actor = User::factory()->create();
        [$ticket] = $this->issueTicketFor($event);

        $result = app(CheckInTicket::class)->handle($event, $actor, strtolower($ticket->public_reference));

        $this->assertSame(TicketVerificationOutcome::Valid, $result['outcome']);
        $this->assertSame(CheckInMethod::Manual, $result['check_in']?->method);
        $this->assertDatabaseHas('check_ins', [
            'ticket_id' => $ticket->id,
            'method' => 'manual',
        ]);
    }

    public function test_an_invalid_token_is_rejected_without_an_audit_record(): void
    {
        $event = Event::factory()->create();
        $actor = User::factory()->create();

        $result = app(CheckInTicket::class)->handle($event, $actor, 'v1.not-a-real-token');

        $this->assertSame(TicketVerificationOutcome::Invalid, $result['outcome']);
        $this->assertNull($result['ticket']);
        $this->assertNull($result['check_in']);
        $this->assertDatabaseCount('check_ins', 0);
    }

    public function test_a_ticket_for_another_event_is_rejected_without_an_audit_record(): void
    {
        $scannedEvent = Event::factory()->create();
        $otherEvent = Event::factory()->create();
        $actor = User::factory()->create();
        [$ticket, $token] = $this->issueTicketFor($otherEvent);

        $result = app(CheckInTicket::class)->handle($scannedEvent, $actor, $token);

        $this->assertSame(TicketVerificationOutcome::WrongEvent, $result['outcome']);
        $this->assertNull($result['check_in']);
        $this->assertSame('valid', $ticket->fresh()->status->value);
        $this->assertDatabaseCount('check_ins', 0);
    }

    public function test_a_revoked_ticket_is_rejected_without_an_audit_record(): void
    {
        $event = Event::factory()->create();
        $actor = User::factory()->create();
        [$ticket, $token] = $this->issueTicketFor($event, ['status' => 'revoked']);

        $result = app(CheckInTicket::class)->handle($event, $actor, $token);

        $this->assertSame(TicketVerificationOutcome::Revoked, $result['outcome']);
        $this->assertNull($result['check_in']);
        $this->assertSame('revoked', $ticket->fresh()->status->value);
        $this->assertDatabaseCount('check_ins', 0);
    }

    public function test_a_ticket_for_a_cancelled_registration_is_rejected_without_an_audit_record(): void
    {
        $event = Event::factory()->create();
        $actor = User::factory()->create();
        [$ticket, $token] = $this->issueTicketFor($event, [], ['status' => 'cancelled']);

        $result = app(CheckInTicket::class)->handle($event, $actor, $token);

        $this->assertSame(TicketVerificationOutcome::Cancelled, $result['outcome']);
        $this->assertNull($result['check_in']);
        $this->assertSame('valid', $ticket->fresh()->status->value);
        $this->assertDatabaseCount('check_ins', 0);
    }

    public function test_an_empty_token_is_rejected_without_an_audit_record(): void
    {
        $event = Event::factory()->create();
        $actor = User::factory()->create();

        $result = app(CheckInTicket::class)->handle($event, $actor, '   ');

        $this->assertSame(TicketVerificationOutcome::Invalid, $result['outcome']);
        $this->assertDatabaseCount('check_ins', 0);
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
