<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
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

    public function test_cancelled_events_are_marked_in_the_wallet_and_ticket_detail(): void
    {
        $attendee = User::factory()->create();
        $ticket = $this->ticketFor($attendee);
        $event = $ticket->registration->event;
        $event->forceFill([
            'status' => EventStatus::Cancelled,
            'cancelled_at' => now(),
        ])->save();

        $this->actingAs($attendee)
            ->get('/my/tickets')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tickets.data', 1)
                ->where('tickets.data.0.reference', $ticket->public_reference)
                ->where('tickets.data.0.event_status', EventStatus::Cancelled->value)
                ->where('tickets.data.0.event_status_label', 'Cancelled')
            );

        $this->actingAs($attendee)
            ->get("/my/tickets/{$ticket->public_reference}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('ticket.event.status', EventStatus::Cancelled->value)
                ->where('ticket.event.status_label', 'Cancelled')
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

    public function test_a_revoked_ticket_displays_its_revoked_state(): void
    {
        $attendee = User::factory()->create();
        $ticket = $this->ticketFor($attendee);
        $ticket->status = TicketStatus::Revoked;
        $ticket->save();

        $this->actingAs($attendee)
            ->get("/my/tickets/{$ticket->public_reference}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('ticket.status', TicketStatus::Revoked->value)
                ->where('ticket.status_label', 'Revoked')
            );
    }

    public function test_ticket_urls_use_the_public_reference_instead_of_the_database_id(): void
    {
        $attendee = User::factory()->create();
        $ticket = $this->ticketFor($attendee);

        $this->actingAs($attendee)
            ->get("/my/tickets/{$ticket->id}")
            ->assertNotFound();
    }

    public function test_upcoming_tickets_are_ordered_by_the_soonest_event(): void
    {
        $attendee = User::factory()->create();
        $later = $this->ticketFor($attendee, [
            'starts_at' => now()->addWeeks(3),
            'ends_at' => now()->addWeeks(3)->addHours(2),
        ]);
        $sooner = $this->ticketFor($attendee, [
            'starts_at' => now()->addWeek(),
            'ends_at' => now()->addWeek()->addHours(2),
        ]);

        $this->actingAs($attendee)
            ->get('/my/tickets')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tickets.data', 2)
                ->where('tickets.data.0.reference', $sooner->public_reference)
                ->where('tickets.data.1.reference', $later->public_reference)
            );
    }

    public function test_past_tickets_are_ordered_by_the_most_recent_event(): void
    {
        $attendee = User::factory()->create();
        $older = $this->ticketFor($attendee, [
            'starts_at' => now()->subWeeks(3),
            'ends_at' => now()->subWeeks(3)->addHours(2),
        ]);
        $recent = $this->ticketFor($attendee, [
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subWeek()->addHours(2),
        ]);

        $this->actingAs($attendee)
            ->get('/my/tickets?filter=past')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tickets.data', 2)
                ->where('tickets.data.0.reference', $recent->public_reference)
                ->where('tickets.data.1.reference', $older->public_reference)
            );
    }

    public function test_an_online_ticket_does_not_expose_the_joining_url(): void
    {
        $attendee = User::factory()->create();
        $event = Event::factory()->published()->online()->create([
            'starts_at' => now()->addWeek(),
            'ends_at' => now()->addWeek()->addHours(2),
            'online_url' => 'https://meet.example.com/secret-room',
        ]);
        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'attendee_id' => $attendee->id,
        ]);
        $ticket = Ticket::factory()->create(['registration_id' => $registration->id]);

        $this->actingAs($attendee)
            ->get("/my/tickets/{$ticket->public_reference}")
            ->assertOk()
            ->assertDontSee('secret-room')
            ->assertInertia(fn (Assert $page) => $page
                ->where('ticket.event.event_type', 'online')
                ->missing('ticket.event.online_url')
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
