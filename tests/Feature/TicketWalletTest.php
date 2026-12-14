<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TicketWalletTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_view_the_ticket_wallet(): void
    {
        $ticket = $this->ticketFor(User::factory()->create());

        $this->get('/my/tickets')->assertRedirect('/login');
        $this->get("/my/tickets/{$ticket->public_reference}")->assertRedirect('/login');
    }

    public function test_unverified_users_cannot_view_the_ticket_wallet(): void
    {
        $attendee = User::factory()->unverified()->create();
        $ticket = $this->ticketFor($attendee);

        $this->actingAs($attendee)->get('/my/tickets')->assertRedirect('/email/verify');
        $this->actingAs($attendee)
            ->get("/my/tickets/{$ticket->public_reference}")
            ->assertRedirect('/email/verify');
    }

    public function test_the_wallet_lists_only_the_authenticated_attendees_tickets(): void
    {
        $attendee = User::factory()->create();
        $ticket = $this->ticketFor($attendee);
        $this->ticketFor(User::factory()->create());

        $this->actingAs($attendee)
            ->get('/my/tickets')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tickets/Index')
                ->has('tickets.data', 1)
                ->where('tickets.data.0.reference', $ticket->public_reference)
                ->where('filter', 'upcoming')
                ->where('counts.upcoming', 1)
                ->where('counts.past', 0)
            );
    }

    public function test_upcoming_and_past_tickets_are_split_by_event_end_time(): void
    {
        $attendee = User::factory()->create();
        $upcoming = $this->ticketFor($attendee);
        $past = $this->ticketFor($attendee, [
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->subDays(2),
        ]);

        $this->actingAs($attendee)
            ->get('/my/tickets')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tickets.data', 1)
                ->where('tickets.data.0.reference', $upcoming->public_reference)
                ->where('counts.upcoming', 1)
                ->where('counts.past', 1)
            );

        $this->actingAs($attendee)
            ->get('/my/tickets?filter=past')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tickets/Index')
                ->has('tickets.data', 1)
                ->where('tickets.data.0.reference', $past->public_reference)
                ->where('filter', 'past')
            );
    }

    public function test_registrations_without_a_ticket_are_not_listed(): void
    {
        $attendee = User::factory()->create();
        Registration::factory()->create(['attendee_id' => $attendee->id]);

        $this->actingAs($attendee)
            ->get('/my/tickets')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('tickets.data', 0));
    }

    public function test_the_owner_can_view_a_ticket_with_a_rendered_qr_code(): void
    {
        $attendee = User::factory()->create();
        $ticket = $this->ticketFor($attendee);

        $this->actingAs($attendee)
            ->get("/my/tickets/{$ticket->public_reference}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tickets/Show')
                ->where('ticket.reference', $ticket->public_reference)
                ->where('ticket.status', TicketStatus::Valid->value)
                ->where('ticket.attendee_name', $attendee->name)
                ->where('ticket.event.title', $ticket->registration->event->title)
                ->where('ticket.qr_data_uri', fn (string $value): bool => str_starts_with($value, 'data:image/svg+xml;base64,'))
                ->missing('ticket.qr_token_hash')
            );
    }

    public function test_an_attendee_cannot_view_another_attendees_ticket(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $ticket = $this->ticketFor($owner);

        $this->actingAs($intruder)
            ->get("/my/tickets/{$ticket->public_reference}")
            ->assertForbidden();
    }

    public function test_an_unknown_ticket_reference_returns_not_found(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/my/tickets/ZZZZZZZZZZ')
            ->assertNotFound();
    }

    public function test_a_checked_in_ticket_displays_its_check_in_state(): void
    {
        $attendee = User::factory()->create();
        $ticket = $this->ticketFor($attendee);
        $ticket->status = TicketStatus::CheckedIn;
        $ticket->checked_in_at = now();
        $ticket->save();

        $this->actingAs($attendee)
            ->get("/my/tickets/{$ticket->public_reference}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('ticket.status', TicketStatus::CheckedIn->value)
                ->where('ticket.status_label', 'Checked in')
                ->whereNot('ticket.checked_in_at_display', null)
            );
    }

    /**
     * Create a confirmed registration with a ticket for the attendee.
     *
     * @param  array<string, mixed>  $eventAttributes
     */
    private function ticketFor(User $attendee, array $eventAttributes = []): Ticket
    {
        $event = Event::factory()->published()->create(array_merge([
            'starts_at' => now()->addWeek(),
            'ends_at' => now()->addWeek()->addHours(3),
        ], $eventAttributes));

        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'attendee_id' => $attendee->id,
        ]);

        return Ticket::factory()->create(['registration_id' => $registration->id]);
    }
}
