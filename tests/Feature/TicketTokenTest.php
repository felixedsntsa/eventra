<?php

namespace Tests\Feature;

use App\Actions\Tickets\TicketToken;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class TicketTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_references_avoid_ambiguous_characters(): void
    {
        $tokens = app(TicketToken::class);

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{10}$/', $tokens->reference());
        }
    }

    public function test_the_token_is_deterministic_for_a_public_reference(): void
    {
        $tokens = app(TicketToken::class);

        $first = $tokens->for('ABCDEFGHJK');
        $second = $tokens->for('ABCDEFGHJK');
        $other = $tokens->for('ABCDEFGHJL');

        $this->assertSame($first, $second);
        $this->assertNotSame($first, $other);
        $this->assertStringStartsWith('v1.', $first);
        $this->assertSame(46, strlen($first));
        $this->assertStringNotContainsString('ABCDEFGHJK', $first);
    }

    public function test_the_wallet_can_rerender_and_verify_a_ticket_token(): void
    {
        $ticket = Ticket::factory()->create();
        $tokens = app(TicketToken::class);

        $token = $tokens->render($ticket);

        $this->assertTrue($tokens->matches($ticket, $token));
        $this->assertDatabaseHas('tickets', ['qr_token_hash' => $tokens->hash($token)]);
    }

    public function test_a_tampered_token_does_not_match(): void
    {
        $ticket = Ticket::factory()->create();
        $tokens = app(TicketToken::class);

        $token = $tokens->render($ticket);
        $tampered = substr($token, 0, 3).($token[3] === 'A' ? 'B' : 'A').substr($token, 4);

        $this->assertNotSame($token, $tampered);
        $this->assertFalse($tokens->matches($ticket, $tampered));
    }

    public function test_rerendering_fails_when_the_application_key_changes(): void
    {
        $ticket = Ticket::factory()->create();
        $tokens = app(TicketToken::class);
        $originalKey = config('app.key');

        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        try {
            $this->expectException(RuntimeException::class);

            $tokens->render($ticket);
        } finally {
            config(['app.key' => $originalKey]);
        }
    }
}
