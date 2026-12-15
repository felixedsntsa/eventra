<?php

namespace App\Actions\CheckIn;

use App\Actions\Tickets\TicketToken;
use App\Enums\CheckInMethod;
use App\Enums\TicketStatus;
use App\Enums\TicketVerificationOutcome;
use App\Models\CheckIn;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class CheckInTicket
{
    public function __construct(
        private readonly TicketToken $ticketToken,
        private readonly VerifyTicket $verifyTicket,
    ) {}

    /**
     * Atomically move a valid ticket to checked in and record the audit row.
     *
     * The ticket row is locked for the whole verification and state transition, so
     * concurrent scans of the same token serialize: one wins and the rest receive
     * already_checked_in. The unique check_ins.ticket_id constraint is the final guard.
     *
     * @return array{outcome: TicketVerificationOutcome, ticket: Ticket|null, check_in: CheckIn|null}
     */
    public function handle(
        Event $event,
        User $actor,
        string $token,
        CheckInMethod $method = CheckInMethod::Qr,
    ): array {
        $token = trim($token);

        if ($token === '') {
            return $this->result(TicketVerificationOutcome::Invalid);
        }

        $tokenHash = $this->ticketToken->hash($token);

        try {
            return DB::transaction(function () use ($event, $actor, $tokenHash, $method): array {
                $ticket = Ticket::query()
                    ->with('registration')
                    ->where('qr_token_hash', $tokenHash)
                    ->lockForUpdate()
                    ->first();

                if ($ticket === null) {
                    return $this->result(TicketVerificationOutcome::Invalid);
                }

                $outcome = $this->verifyTicket->classify($event, $ticket);

                if ($outcome !== TicketVerificationOutcome::Valid) {
                    return $this->result($outcome, $ticket);
                }

                $checkedInAt = now();

                $ticket->status = TicketStatus::CheckedIn;
                $ticket->checked_in_at = $checkedInAt;
                $ticket->save();

                $checkIn = new CheckIn;
                $checkIn->ticket()->associate($ticket);
                $checkIn->event()->associate($event);
                $checkIn->checkedInBy()->associate($actor);
                $checkIn->checked_in_at = $checkedInAt;
                $checkIn->method = $method;
                $checkIn->save();

                return $this->result(TicketVerificationOutcome::Valid, $ticket, $checkIn);
            });
        } catch (UniqueConstraintViolationException) {
            return $this->result(
                TicketVerificationOutcome::AlreadyCheckedIn,
                Ticket::query()->where('qr_token_hash', $tokenHash)->first(),
            );
        }
    }

    /**
     * @return array{outcome: TicketVerificationOutcome, ticket: Ticket|null, check_in: CheckIn|null}
     */
    private function result(
        TicketVerificationOutcome $outcome,
        ?Ticket $ticket = null,
        ?CheckIn $checkIn = null,
    ): array {
        return [
            'outcome' => $outcome,
            'ticket' => $ticket,
            'check_in' => $checkIn,
        ];
    }
}
