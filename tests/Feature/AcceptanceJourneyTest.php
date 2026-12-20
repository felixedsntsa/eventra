<?php

namespace Tests\Feature;

use App\Actions\Tickets\TicketToken;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\EventStaff;
use App\Models\OrganizerProfile;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AcceptanceJourneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_journey_from_publish_to_duplicate_check_in(): void
    {
        $organizer = $this->organizer();
        $staff = User::factory()->create();
        $attendee = User::factory()->create();

        $event = $this->createEventViaHttp($organizer);

        $this->assertSame($organizer->organizerProfile->id, $event->organizer_profile_id);
        $this->assertSame(EventStatus::Draft, $event->status);
        $this->assertSame('eventra-acceptance-summit', $event->slug);

        $this->publishViaHttp($organizer, $event);

        $this->get("/events/{$event->slug}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('events/Show')
                ->where('event.slug', $event->slug)
                ->where('event.title', $event->title)
                ->where('event.status', EventStatus::Published->value)
            );

        $this->assignStaffViaHttp($organizer, $event, $staff);

        $this->assertDatabaseHas('event_staff', [
            'event_id' => $event->id,
            'user_id' => $staff->id,
            'assigned_by' => $organizer->id,
        ]);

        $ticket = $this->registerViaHttp($event, $attendee);
        $token = app(TicketToken::class)->render($ticket);

        $this->actingAs($attendee)
            ->get('/my/tickets')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tickets/Index')
                ->has('tickets.data', 1)
                ->where('tickets.data.0.reference', $ticket->public_reference)
                ->where('tickets.data.0.event_title', $event->title)
                ->where('tickets.data.0.event_status', EventStatus::Published->value)
                ->where('tickets.data.0.ticket_status', TicketStatus::Valid->value)
            );

        $this->actingAs($attendee)
            ->get("/my/tickets/{$ticket->public_reference}")
            ->assertOk()
            ->assertDontSee($token)
            ->assertInertia(fn (Assert $page) => $page
                ->component('tickets/Show')
                ->where('ticket.reference', $ticket->public_reference)
                ->where('ticket.status', TicketStatus::Valid->value)
                ->where('ticket.event.title', $event->title)
                ->where('ticket.qr_data_uri', fn (string $value): bool => str_starts_with($value, 'data:image/svg+xml;base64,'))
                ->missing('ticket.qr_token_hash')
            );

        $this->actingAs($staff)
            ->get("/organizer/events/{$event->id}/check-in")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/events/CheckIn')
                ->where('event.id', $event->id)
                ->where('event.checked_in_count', 0)
            );

        $this->actingAs($staff)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertRedirect("/organizer/events/{$event->id}/check-in")
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'valid'
                && $result['reference'] === $ticket->public_reference
                && $result['attendee_name'] === $attendee->name
                && $result['method_label'] === 'QR scan'
                && $result['checked_in_at_display'] !== null);

        $this->assertDatabaseHas('check_ins', [
            'ticket_id' => $ticket->id,
            'event_id' => $event->id,
            'checked_in_by' => $staff->id,
            'method' => 'qr',
        ]);

        $ticket->refresh();

        $this->assertSame(TicketStatus::CheckedIn, $ticket->status);
        $this->assertNotNull($ticket->checked_in_at);

        $this->actingAs($staff)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertRedirect("/organizer/events/{$event->id}/check-in")
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'already_checked_in'
                && $result['reference'] === $ticket->public_reference
                && $result['attendee_name'] === $attendee->name);

        $this->assertDatabaseCount('check_ins', 1);

        $this->actingAs($staff)
            ->get("/organizer/events/{$event->id}/check-in")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/events/CheckIn')
                ->where('event.checked_in_count', 1)
                ->where('checkInResult.outcome', 'already_checked_in')
                ->where('checkInResult.reference', $ticket->public_reference)
            );

        $this->actingAs($attendee)
            ->get("/my/tickets/{$ticket->public_reference}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tickets/Show')
                ->where('ticket.status', TicketStatus::CheckedIn->value)
                ->where('ticket.status_label', 'Checked in')
            );
    }

    public function test_organizer_and_staff_ownership_boundaries_are_enforced(): void
    {
        $owner = $this->organizer();
        $otherOrganizer = $this->organizer();
        $staff = User::factory()->create();
        $otherEventStaff = User::factory()->create();
        $attendee = User::factory()->create();

        $event = $this->createEventViaHttp($owner);
        $this->publishViaHttp($owner, $event);
        $this->assignStaffViaHttp($owner, $event, $staff);
        $ticket = $this->registerViaHttp($event, $attendee);
        $token = app(TicketToken::class)->render($ticket);

        $otherEvent = Event::factory()->for($otherOrganizer->organizerProfile, 'organizerProfile')->create();
        EventStaff::factory()->create([
            'event_id' => $otherEvent->id,
            'user_id' => $otherEventStaff->id,
            'assigned_by' => $otherOrganizer->id,
        ]);

        $prospect = User::factory()->create();

        $this->actingAs($otherOrganizer)
            ->get("/organizer/events/{$event->id}/edit")
            ->assertForbidden();

        $this->actingAs($otherOrganizer)
            ->put("/organizer/events/{$event->id}", $this->eventPayload(['title' => 'Hijacked']))
            ->assertForbidden();

        $this->actingAs($otherOrganizer)
            ->post("/organizer/events/{$event->id}/publish")
            ->assertForbidden();

        $this->actingAs($otherOrganizer)
            ->post("/organizer/events/{$event->id}/cancel")
            ->assertForbidden();

        $this->actingAs($otherOrganizer)
            ->post("/organizer/events/{$event->id}/staff", ['email' => $prospect->email])
            ->assertForbidden();

        $this->actingAs($otherOrganizer)
            ->get("/organizer/events/{$event->id}/participants")
            ->assertForbidden();

        $this->actingAs($otherOrganizer)
            ->get("/organizer/events/{$event->id}/participants/export")
            ->assertForbidden();

        $this->actingAs($otherOrganizer)
            ->get("/organizer/events/{$event->id}/analytics")
            ->assertForbidden();

        $this->actingAs($otherOrganizer)
            ->get("/organizer/events/{$event->id}/check-in")
            ->assertForbidden();

        $this->actingAs($otherOrganizer)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertForbidden();

        $this->actingAs($staff)
            ->get("/organizer/events/{$event->id}/edit")
            ->assertForbidden();

        $this->actingAs($staff)
            ->put("/organizer/events/{$event->id}", $this->eventPayload(['title' => 'Hijacked']))
            ->assertForbidden();

        $this->actingAs($staff)
            ->post("/organizer/events/{$event->id}/cancel")
            ->assertForbidden();

        $this->actingAs($staff)
            ->post("/organizer/events/{$event->id}/staff", ['email' => $prospect->email])
            ->assertForbidden();

        $this->actingAs($staff)
            ->get("/organizer/events/{$event->id}/participants")
            ->assertForbidden();

        $this->actingAs($staff)
            ->get("/organizer/events/{$event->id}/participants/export")
            ->assertForbidden();

        $this->actingAs($staff)
            ->get("/organizer/events/{$event->id}/analytics")
            ->assertForbidden();

        $this->actingAs($staff)
            ->get("/organizer/events/{$event->id}/check-in")
            ->assertOk();

        $this->actingAs($otherEventStaff)
            ->get("/organizer/events/{$event->id}/check-in")
            ->assertForbidden();

        $this->actingAs($otherEventStaff)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertForbidden();

        $this->actingAs($otherEventStaff)
            ->get("/organizer/events/{$otherEvent->id}/check-in")
            ->assertOk();

        $event->refresh();
        $ticket->refresh();

        $this->assertSame('Eventra Acceptance Summit', $event->title);
        $this->assertSame(EventStatus::Published, $event->status);
        $this->assertDatabaseMissing('event_staff', [
            'event_id' => $event->id,
            'user_id' => $prospect->id,
        ]);
        $this->assertDatabaseCount('check_ins', 0);
        $this->assertSame(TicketStatus::Valid, $ticket->status);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->get("/organizer/events/{$event->id}/edit")->assertRedirect('/login');
        $this->get("/organizer/events/{$event->id}/check-in")->assertRedirect('/login');
        $this->post("/organizer/events/{$event->id}/check-in", ['code' => $token])->assertRedirect('/login');
        $this->assertDatabaseCount('check_ins', 0);
    }

    public function test_attendee_ticket_and_role_boundaries_are_enforced(): void
    {
        $owner = $this->organizer();
        $staff = User::factory()->create();
        $attendee = User::factory()->create();
        $otherAttendee = User::factory()->create();

        $event = $this->createEventViaHttp($owner);
        $this->publishViaHttp($owner, $event);
        $this->assignStaffViaHttp($owner, $event, $staff);

        $ticket = $this->registerViaHttp($event, $attendee);
        $otherTicket = $this->registerViaHttp($event, $otherAttendee);
        $token = app(TicketToken::class)->render($ticket);

        $this->actingAs($attendee)
            ->get('/my/tickets')
            ->assertOk()
            ->assertDontSee($otherTicket->public_reference)
            ->assertInertia(fn (Assert $page) => $page
                ->component('tickets/Index')
                ->has('tickets.data', 1)
                ->where('tickets.data.0.reference', $ticket->public_reference)
            );

        $this->actingAs($otherAttendee)
            ->get("/my/tickets/{$ticket->public_reference}")
            ->assertForbidden();

        $this->actingAs($attendee)
            ->get("/organizer/events/{$event->id}/edit")
            ->assertForbidden();

        $this->actingAs($attendee)
            ->get("/organizer/events/{$event->id}/participants")
            ->assertForbidden();

        $this->actingAs($attendee)
            ->get("/organizer/events/{$event->id}/participants/export")
            ->assertForbidden();

        $this->actingAs($attendee)
            ->get("/organizer/events/{$event->id}/analytics")
            ->assertForbidden();

        $this->actingAs($attendee)
            ->get("/organizer/events/{$event->id}/check-in")
            ->assertForbidden();

        $this->actingAs($attendee)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertForbidden();

        $this->actingAs($attendee)->get('/admin')->assertForbidden();
        $this->actingAs($attendee)->get('/admin/users')->assertForbidden();

        $this->assertSame(TicketStatus::Valid, $ticket->fresh()->status);
        $this->assertDatabaseCount('check_ins', 0);

        $unverified = User::factory()->unverified()->create();

        $this->actingAs($unverified)
            ->post("/events/{$event->slug}/register")
            ->assertRedirect('/email/verify');

        $this->actingAs($unverified)
            ->get("/my/tickets/{$ticket->public_reference}")
            ->assertRedirect('/email/verify');

        $this->assertSame(2, Registration::query()->where('event_id', $event->id)->count());

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->get('/my/tickets')->assertRedirect('/login');
        $this->get("/my/tickets/{$ticket->public_reference}")->assertRedirect('/login');
        $this->post("/events/{$event->slug}/register")->assertRedirect('/login');
    }

    private function organizer(): User
    {
        $user = User::factory()->create();
        OrganizerProfile::factory()->for($user)->create();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function eventPayload(array $overrides = []): array
    {
        $localNow = now('Asia/Jakarta');

        return array_merge([
            'title' => 'Eventra Acceptance Summit',
            'summary' => 'A compact acceptance journey event.',
            'description' => 'Event used to verify the core end-to-end HTTP journey.',
            'category_id' => Category::factory()->create()->id,
            'event_type' => 'in_person',
            'venue_name' => 'Acceptance Hall',
            'venue_address' => '10 Journey Street',
            'starts_at' => $localNow->copy()->addWeek()->format('Y-m-d\TH:i'),
            'ends_at' => $localNow->copy()->addWeek()->addHours(4)->format('Y-m-d\TH:i'),
            'timezone' => 'Asia/Jakarta',
            'registration_opens_at' => $localNow->copy()->subDay()->format('Y-m-d\TH:i'),
            'registration_closes_at' => $localNow->copy()->addDays(5)->format('Y-m-d\TH:i'),
            'capacity' => 50,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createEventViaHttp(User $organizer, array $overrides = []): Event
    {
        $this->actingAs($organizer)
            ->post('/organizer/events', $this->eventPayload($overrides))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        return Event::query()
            ->where('organizer_profile_id', $organizer->organizerProfile->id)
            ->sole();
    }

    private function publishViaHttp(User $organizer, Event $event): void
    {
        $this->actingAs($organizer)
            ->post("/organizer/events/{$event->id}/publish")
            ->assertSessionHasNoErrors()
            ->assertRedirect("/organizer/events/{$event->id}/edit")
            ->assertSessionHas('success', 'Event published.');

        $event->refresh();

        $this->assertSame(EventStatus::Published, $event->status);
        $this->assertNotNull($event->published_at);
    }

    private function assignStaffViaHttp(User $organizer, Event $event, User $staff): void
    {
        $this->actingAs($organizer)
            ->post("/organizer/events/{$event->id}/staff", ['email' => $staff->email])
            ->assertSessionHasNoErrors()
            ->assertRedirect("/organizer/events/{$event->id}/staff")
            ->assertSessionHas('success');
    }

    private function registerViaHttp(Event $event, User $attendee): Ticket
    {
        $this->actingAs($attendee)
            ->post("/events/{$event->slug}/register")
            ->assertSessionHasNoErrors()
            ->assertRedirect("/events/{$event->slug}")
            ->assertSessionHas('success', 'Registration confirmed.');

        $registration = Registration::query()
            ->where('event_id', $event->id)
            ->where('attendee_id', $attendee->id)
            ->sole();

        $this->assertSame(RegistrationStatus::Confirmed, $registration->status);
        $this->assertNotNull($registration->registered_at);

        $ticket = $registration->ticket;

        $this->assertNotNull($ticket);
        $this->assertSame(TicketStatus::Valid, $ticket->status);
        $this->assertSame(64, strlen($ticket->qr_token_hash));

        return $ticket;
    }
}
