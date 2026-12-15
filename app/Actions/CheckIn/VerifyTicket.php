<?php

namespace App\Actions\CheckIn;

use App\Actions\Tickets\TicketToken;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Enums\TicketVerificationOutcome;
use App\Models\Event;
use App\Models\Ticket;

class VerifyTicket
{
    public function __construct(private readonly TicketToken $ticketToken) {}

    /**
     * Resolve a raw QR token to a ticket and report whether it may be checked in.
     *
     * Verification is read-only. The ticket is looked up by its stored hash so a
     * guessed or tampered token cannot reveal a ticket. Event ownership is checked
     * before ticket state to avoid leaking another event's ticket status.
     *
     * @return array{outcome: TicketVerificationOutcome, ticket: Ticket|null}
     */
    public function handle(Event $event, string $token): array
    {
        $token = trim($token);

        if ($token === '') {
            return $this->result(TicketVerificationOutcome::Invalid);
        }

        $ticket = Ticket::query()
            ->with('registration')
            ->where('qr_token_hash', $this->ticketToken->hash($token))
            ->first();

        if ($ticket === null) {
            return $this->result(TicketVerificationOutcome::Invalid);
        }

        return $this->result($this->classify($event, $ticket), $ticket);
    }

    /**
     * Classify an already-resolved ticket against the event being checked in.
     *
     * Kept separate so the atomic check-in action can classify a row it has locked.
     */
    public function classify(Event $event, Ticket $ticket): TicketVerificationOutcome
    {
        $ticket->loadMissing('registration');

        if ($ticket->registration->event_id !== $event->id) {
            return TicketVerificationOutcome::WrongEvent;
        }

        if ($ticket->status === TicketStatus::Revoked) {
            return TicketVerificationOutcome::Revoked;
        }

        if ($ticket->status === TicketStatus::CheckedIn) {
            return TicketVerificationOutcome::AlreadyCheckedIn;
        }

        if ($ticket->registration->status === RegistrationStatus::Cancelled) {
            return TicketVerificationOutcome::Cancelled;
        }

        return TicketVerificationOutcome::Valid;
    }

    /**
     * @return array{outcome: TicketVerificationOutcome, ticket: Ticket|null}
     */
    private function result(TicketVerificationOutcome $outcome, ?Ticket $ticket = null): array
    {
        return [
            'outcome' => $outcome,
            'ticket' => $ticket,
        ];
    }
}
