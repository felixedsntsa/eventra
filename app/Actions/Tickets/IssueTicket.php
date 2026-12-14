<?php

namespace App\Actions\Tickets;

use App\Models\Registration;
use App\Models\Ticket;

class IssueTicket
{
    private const REFERENCE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const REFERENCE_LENGTH = 10;

    /**
     * Issue a valid ticket for a confirmed registration.
     *
     * The raw token is returned to the caller and never persisted in plaintext.
     *
     * @return array{ticket: Ticket, token: string}
     */
    public function handle(Registration $registration): array
    {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

        $ticket = $registration->ticket()->create([
            'public_reference' => $this->publicReference(),
            'qr_token_hash' => hash('sha256', $token),
            'issued_at' => now(),
        ]);

        return [
            'ticket' => $ticket,
            'token' => $token,
        ];
    }

    /**
     * Build a non-sequential, human-readable reference without ambiguous characters.
     */
    private function publicReference(): string
    {
        $reference = '';
        $maxIndex = strlen(self::REFERENCE_ALPHABET) - 1;

        for ($position = 0; $position < self::REFERENCE_LENGTH; $position++) {
            $reference .= self::REFERENCE_ALPHABET[random_int(0, $maxIndex)];
        }

        return $reference;
    }
}
