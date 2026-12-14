<?php

namespace App\Actions\Tickets;

use App\Models\Ticket;
use Illuminate\Support\Facades\Config;
use RuntimeException;

class TicketToken
{
    private const VERSION = 'v1';

    private const REFERENCE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const REFERENCE_LENGTH = 10;

    /**
     * Build a non-sequential, human-readable public reference.
     */
    public function reference(): string
    {
        $reference = '';
        $maxIndex = strlen(self::REFERENCE_ALPHABET) - 1;

        for ($position = 0; $position < self::REFERENCE_LENGTH; $position++) {
            $reference .= self::REFERENCE_ALPHABET[random_int(0, $maxIndex)];
        }

        return $reference;
    }

    /**
     * Derive the opaque QR token for a public reference.
     *
     * The token is deterministic for a given reference and application key, which
     * lets the wallet re-render it later without storing the raw token.
     */
    public function for(string $publicReference): string
    {
        $signature = hash_hmac(
            'sha256',
            self::VERSION.':ticket:'.$publicReference,
            $this->key(),
            true,
        );

        return self::VERSION.'.'.rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
    }

    /**
     * Hash a token for storage and lookup.
     */
    public function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Check a submitted token against a stored ticket hash.
     */
    public function matches(Ticket $ticket, string $token): bool
    {
        return hash_equals($ticket->qr_token_hash, $this->hash($token));
    }

    /**
     * Re-render the QR token for an existing ticket.
     *
     * @throws RuntimeException when the stored hash no longer matches the application key
     */
    public function render(Ticket $ticket): string
    {
        $token = $this->for($ticket->public_reference);

        if (! $this->matches($ticket, $token)) {
            throw new RuntimeException('The ticket token no longer matches the application key.');
        }

        return $token;
    }

    private function key(): string
    {
        $key = Config::get('app.key');

        if (! is_string($key) || $key === '') {
            throw new RuntimeException('The application key is not configured.');
        }

        return $key;
    }
}
