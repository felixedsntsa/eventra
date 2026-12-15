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
use Illuminate\Support\Str;

class CheckInTicket
{
    public function __construct(
        private readonly TicketToken $ticketToken,
        private readonly VerifyTicket $verifyTicket,
    ) {}

    /**
     * Atomically move a valid ticket to checked in and record the audit row.
     *
     * Accepts either a full QR token or the human-readable public reference used
     * by manual fallback. The ticket row is locked for the whole verification and
     * state transition, so concurrent scans of the same code serialize: one wins
     * and the rest receive already_checked_in. The unique check_ins.ticket_id
     * constraint is the final guard.
     *
     * @return array{outcome: TicketVerificationOutcome, ticket: Ticket|null, check_in: CheckIn|null}
     */
    public function handle(
        Event $event,
        User $actor,
        string $code,
        ?CheckInMethod $method = null,
    ): array {
        $code = trim($code);

        if ($code === '') {
            return $this->result(TicketVerificationOutcome::Invalid);
        }

        $method ??= $this->methodFor($code);

        try {
            return DB::transaction(function () use ($event, $actor, $code, $method): array {
                $ticket = $this->findTicket($code, lockForUpdate: true);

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
                $this->findTicket($code, lockForUpdate: false),
            );
        }
    }

    /**
     * Resolve either a full QR token or a public reference to a ticket.
     */
    private function findTicket(string $code, bool $lockForUpdate): ?Ticket
    {
        $query = Ticket::query()->with('registration');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        if (str_starts_with($code, 'v1.')) {
            return $query->where('qr_token_hash', $this->ticketToken->hash($code))->first();
        }

        return $query->where('public_reference', Str::upper($code))->first();
    }

    private function methodFor(string $code): CheckInMethod
    {
        return str_starts_with($code, 'v1.') ? CheckInMethod::Qr : CheckInMethod::Manual;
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
