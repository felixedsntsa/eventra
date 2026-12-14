<?php

namespace App\Actions\Tickets;

use App\Models\Registration;
use App\Models\Ticket;

class IssueTicket
{
    public function __construct(private readonly TicketToken $ticketToken) {}

    /**
     * Issue a valid ticket for a confirmed registration.
     *
     * Only the token hash is persisted; the raw token is returned so it can be
     * shown at issuance or re-rendered by the wallet later.
     *
     * @return array{ticket: Ticket, token: string}
     */
    public function handle(Registration $registration): array
    {
        $publicReference = $this->ticketToken->reference();
        $token = $this->ticketToken->for($publicReference);

        $ticket = $registration->ticket()->create([
            'public_reference' => $publicReference,
            'qr_token_hash' => $this->ticketToken->hash($token),
            'issued_at' => now(),
        ]);

        return [
            'ticket' => $ticket,
            'token' => $token,
        ];
    }
}
