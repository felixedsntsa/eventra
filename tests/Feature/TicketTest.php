<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Registration;
use App\Models\Ticket;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_factory_creates_a_valid_ticket_for_a_registration(): void
    {
        $ticket = Ticket::factory()->create();

        $this->assertSame(TicketStatus::Valid, $ticket->status);
        $this->assertInstanceOf(Registration::class, $ticket->registration);
        $this->assertNotNull($ticket->issued_at);
        $this->assertNull($ticket->checked_in_at);
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{10}$/', $ticket->public_reference);
        $this->assertSame(64, strlen($ticket->qr_token_hash));
    }

    public function test_checked_in_and_revoked_states_set_the_expected_fields(): void
    {
        $checkedIn = Ticket::factory()->checkedIn()->create();
        $revoked = Ticket::factory()->revoked()->create();

        $this->assertSame(TicketStatus::CheckedIn, $checkedIn->status);
        $this->assertNotNull($checkedIn->checked_in_at);

        $this->assertSame(TicketStatus::Revoked, $revoked->status);
        $this->assertNull($revoked->checked_in_at);
    }

    public function test_status_and_check_in_timestamp_are_not_mass_assignable(): void
    {
        $ticket = new Ticket;

        $this->assertTrue($ticket->isFillable('public_reference'));
        $this->assertTrue($ticket->isFillable('qr_token_hash'));
        $this->assertFalse($ticket->isFillable('status'));
        $this->assertFalse($ticket->isFillable('checked_in_at'));
    }

    public function test_the_qr_token_hash_is_hidden_from_serialization(): void
    {
        $ticket = Ticket::factory()->create();

        $this->assertArrayNotHasKey('qr_token_hash', $ticket->toArray());
    }

    public function test_public_reference_must_be_unique(): void
    {
        $ticket = Ticket::factory()->create(['public_reference' => 'ABCDEF123456']);

        $this->expectException(QueryException::class);

        Ticket::factory()->create(['public_reference' => 'ABCDEF123456']);
    }

    public function test_qr_token_hash_must_be_unique(): void
    {
        $ticket = Ticket::factory()->create(['qr_token_hash' => hash('sha256', 'duplicate-token')]);

        $this->expectException(QueryException::class);

        Ticket::factory()->create(['qr_token_hash' => $ticket->qr_token_hash]);
    }

    public function test_a_registration_can_have_only_one_ticket(): void
    {
        $ticket = Ticket::factory()->create();

        $this->expectException(QueryException::class);

        Ticket::factory()->create(['registration_id' => $ticket->registration_id]);
    }

    public function test_status_check_constraint_rejects_unknown_values(): void
    {
        $ticket = Ticket::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('tickets')
            ->where('id', $ticket->id)
            ->update(['status' => 'expired']);
    }

    public function test_deleting_a_registration_deletes_its_ticket(): void
    {
        $ticket = Ticket::factory()->create();

        $ticket->registration->delete();

        $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
    }

    public function test_deleting_an_event_deletes_its_tickets(): void
    {
        $ticket = Ticket::factory()->create();

        $ticket->registration->event->delete();

        $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
    }

    public function test_deleting_an_attendee_deletes_their_tickets(): void
    {
        $ticket = Ticket::factory()->create();

        $ticket->registration->attendee->delete();

        $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
    }
}
