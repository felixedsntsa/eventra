<?php

namespace Tests\Feature;

use App\Actions\CheckIn\VerifyTicket;
use App\Actions\Tickets\TicketToken;
use App\Enums\TicketVerificationOutcome;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifyTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_valid_token_is_verified_without_changing_the_ticket(): void
    {
        $event = Event::factory()->create();
        [$ticket, $token] = $this->issueTicketFor($event);

        $result = app(VerifyTicket::class)->handle($event, $token);

        $this->assertSame(TicketVerificationOutcome::Valid, $result['outcome']);
        $this->assertSame($ticket->id, $result['ticket']?->id);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => 'valid',
            'checked_in_at' => null,
        ]);
    }

    public function test_a_token_from_another_event_is_rejected(): void
    {
        $scannedEvent = Event::factory()->create();
        $otherEvent = Event::factory()->create();
        [$ticket, $token] = $this->issueTicketFor($otherEvent);

        $result = app(VerifyTicket::class)->handle($scannedEvent, $token);

        $this->assertSame(TicketVerificationOutcome::WrongEvent, $result['outcome']);
        $this->assertSame($ticket->id, $result['ticket']?->id);
    }

    public function test_a_tampered_token_is_invalid(): void
    {
        $event = Event::factory()->create();
        [, $token] = $this->issueTicketFor($event);

        $tampered = substr($token, 0, 4).($token[4] === 'A' ? 'B' : 'A').substr($token, 5);

        $result = app(VerifyTicket::class)->handle($event, $tampered);

        $this->assertSame(TicketVerificationOutcome::Invalid, $result['outcome']);
        $this->assertNull($result['ticket']);
    }

    public function test_an_empty_or_unknown_token_is_invalid(): void
    {
        $event = Event::factory()->create();

        $verifyTicket = app(VerifyTicket::class);

        $this->assertSame(TicketVerificationOutcome::Invalid, $verifyTicket->handle($event, '')['outcome']);
        $this->assertSame(TicketVerificationOutcome::Invalid, $verifyTicket->handle($event, '   ')['outcome']);
        $this->assertSame(TicketVerificationOutcome::Invalid, $verifyTicket->handle($event, 'v1.not-a-real-token')['outcome']);
    }

    public function test_surrounding_whitespace_from_a_scanner_is_ignored(): void
    {
        $event = Event::factory()->create();
        [, $token] = $this->issueTicketFor($event);

        $result = app(VerifyTicket::class)->handle($event, "  {$token}\n");

        $this->assertSame(TicketVerificationOutcome::Valid, $result['outcome']);
    }

    public function test_the_public_reference_is_not_accepted_as_a_token(): void
    {
        $event = Event::factory()->create();
        [$ticket] = $this->issueTicketFor($event);

        $result = app(VerifyTicket::class)->handle($event, $ticket->public_reference);

        $this->assertSame(TicketVerificationOutcome::Invalid, $result['outcome']);
        $this->assertNull($result['ticket']);
    }

    public function test_a_revoked_ticket_is_rejected(): void
    {
        $event = Event::factory()->create();
        [$ticket, $token] = $this->issueTicketFor($event, ['status' => 'revoked']);

        $result = app(VerifyTicket::class)->handle($event, $token);

        $this->assertSame(TicketVerificationOutcome::Revoked, $result['outcome']);
        $this->assertSame($ticket->id, $result['ticket']?->id);
    }

    public function test_an_already_checked_in_ticket_is_reported_as_duplicate(): void
    {
        $event = Event::factory()->create();
        [$ticket, $token] = $this->issueTicketFor($event, [
            'status' => 'checked_in',
            'checked_in_at' => now(),
        ]);

        $result = app(VerifyTicket::class)->handle($event, $token);

        $this->assertSame(TicketVerificationOutcome::AlreadyCheckedIn, $result['outcome']);
        $this->assertSame($ticket->id, $result['ticket']?->id);
    }

    public function test_a_ticket_for_a_cancelled_registration_is_rejected(): void
    {
        $event = Event::factory()->create();
        [$ticket, $token] = $this->issueTicketFor($event, [], ['status' => 'cancelled']);

        $result = app(VerifyTicket::class)->handle($event, $token);

        $this->assertSame(TicketVerificationOutcome::Cancelled, $result['outcome']);
        $this->assertSame($ticket->id, $result['ticket']?->id);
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
