<?php

namespace Tests\Feature;

use App\Actions\Tickets\TicketToken;
use App\Models\Event;
use App\Models\EventStaff;
use App\Models\OrganizerProfile;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OrganizerParticipantListTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizer_sees_only_their_events_participants_with_safe_ticket_data(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->published()->for($organizer->organizerProfile, 'organizerProfile')->create([
            'title' => 'Campus Hackathon',
            'timezone' => 'Asia/Jakarta',
        ]);

        $confirmed = $this->participant($event, [
            'name' => 'Alice Attendee',
            'email' => 'alice@example.com',
        ], [
            'registered_at' => Carbon::parse('2026-12-20 03:00:00', 'UTC'),
        ]);
        $ticket = Ticket::factory()->checkedIn()->create([
            'registration_id' => $confirmed->id,
            'checked_in_at' => Carbon::parse('2026-12-20 04:05:00', 'UTC'),
        ]);

        $cancelled = $this->participant($event, [
            'name' => 'Bob Builder',
            'email' => 'bob@example.com',
        ], [
            'registered_at' => Carbon::parse('2026-12-19 01:00:00', 'UTC'),
        ], 'cancelled');
        Ticket::factory()->revoked()->create(['registration_id' => $cancelled->id]);

        $otherEvent = Event::factory()->published()->create();
        $this->participant($otherEvent, ['name' => 'Other Event Person']);

        $response = $this->actingAs($organizer)
            ->get("/organizer/events/{$event->id}/participants")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/events/Participants')
                ->where('event.id', $event->id)
                ->where('event.title', 'Campus Hackathon')
                ->where('event.timezone', 'Asia/Jakarta')
                ->where('filters.q', '')
                ->has('participants.data', 2)
                ->where('participants.total', 2)
                ->where('participants.data.0.id', $confirmed->id)
                ->where('participants.data.0.name', 'Alice Attendee')
                ->where('participants.data.0.email', 'alice@example.com')
                ->where('participants.data.0.registration_status', 'confirmed')
                ->where('participants.data.0.registration_status_label', 'Confirmed')
                ->where('participants.data.0.registered_at_display', 'Dec 20, 2026 10:00 AM')
                ->where('participants.data.0.ticket_reference', $ticket->public_reference)
                ->where('participants.data.0.ticket_status', 'checked_in')
                ->where('participants.data.0.ticket_status_label', 'Checked in')
                ->where('participants.data.0.checked_in_at_display', 'Dec 20, 2026 11:05 AM')
                ->where('participants.data.1.name', 'Bob Builder')
                ->where('participants.data.1.registration_status', 'cancelled')
                ->where('participants.data.1.registration_status_label', 'Cancelled')
                ->where('participants.data.1.ticket_status', 'revoked')
            );

        $response->assertDontSee($ticket->qr_token_hash, false);
        $response->assertDontSee(app(TicketToken::class)->render($ticket), false);
        $response->assertDontSee('Other Event Person');
    }

    public function test_search_matches_attendee_name_and_email_case_insensitively_within_the_event(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();
        $otherEvent = Event::factory()->create();

        $this->participant($event, ['name' => 'Alice Attendee', 'email' => 'alice@example.com']);
        $this->participant($event, ['name' => 'Bob Builder', 'email' => 'bob@example.com']);
        $this->participant($otherEvent, ['name' => 'Alice Other Event', 'email' => 'alice.other@example.com']);

        $this->actingAs($organizer)
            ->get("/organizer/events/{$event->id}/participants?q=ALICE")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('participants.data', 1)
                ->where('participants.data.0.name', 'Alice Attendee')
                ->where('filters.q', 'ALICE')
            );

        $this->actingAs($organizer)
            ->get("/organizer/events/{$event->id}/participants?q=BOB%40EXAMPLE.COM")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('participants.data', 1)
                ->where('participants.data.0.name', 'Bob Builder')
                ->where('filters.q', 'BOB@EXAMPLE.COM')
            );

        $this->actingAs($organizer)
            ->get("/organizer/events/{$event->id}/participants?q=nobody")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('participants.data', 0)
                ->where('participants.total', 0)
                ->where('filters.q', 'nobody')
            );
    }

    public function test_search_treats_wildcard_characters_literally(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();

        $this->participant($event, ['name' => '100% Club']);
        $this->participant($event, ['name' => 'Alice Attendee']);

        $this->actingAs($organizer)
            ->get("/organizer/events/{$event->id}/participants?q=".urlencode('%'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('participants.data', 1)
                ->where('participants.data.0.name', '100% Club')
            );
    }

    public function test_other_organizers_staff_and_unassigned_users_cannot_view_participants(): void
    {
        $owner = $this->organizer();
        $event = Event::factory()->for($owner->organizerProfile, 'organizerProfile')->create();
        $this->participant($event, ['name' => 'Private Participant']);

        $otherOrganizer = $this->organizer();
        $this->actingAs($otherOrganizer)
            ->get("/organizer/events/{$event->id}/participants")
            ->assertForbidden()
            ->assertDontSee('Private Participant');

        $staff = User::factory()->create();
        EventStaff::factory()->create([
            'event_id' => $event->id,
            'user_id' => $staff->id,
            'assigned_by' => $owner->id,
        ]);
        $this->actingAs($staff)
            ->get("/organizer/events/{$event->id}/participants")
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->get("/organizer/events/{$event->id}/participants")
            ->assertForbidden();
    }

    public function test_platform_admin_can_view_any_events_participants(): void
    {
        $event = Event::factory()->create();
        $this->participant($event, ['name' => 'Platform Visible Participant']);

        $this->actingAs(User::factory()->platformAdmin()->create())
            ->get("/organizer/events/{$event->id}/participants")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/events/Participants')
                ->has('participants.data', 1)
                ->where('participants.data.0.name', 'Platform Visible Participant')
            );
    }

    public function test_guests_and_unverified_organizers_cannot_view_participants(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();
        $unverified = User::factory()->unverified()->create();
        OrganizerProfile::factory()->for($unverified)->create();

        $this->get("/organizer/events/{$event->id}/participants")->assertRedirect('/login');

        $this->actingAs($unverified)
            ->get("/organizer/events/{$event->id}/participants")
            ->assertRedirect('/email/verify');
    }

    public function test_participant_list_validates_search_and_unknown_events(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();

        $this->actingAs($organizer)
            ->from("/organizer/events/{$event->id}/participants")
            ->get("/organizer/events/{$event->id}/participants?q=".str_repeat('a', 101))
            ->assertRedirect("/organizer/events/{$event->id}/participants")
            ->assertSessionHasErrors('q');

        $this->actingAs($organizer)
            ->get('/organizer/events/999999/participants')
            ->assertNotFound();
    }

    private function organizer(): User
    {
        $user = User::factory()->create();
        OrganizerProfile::factory()->for($user)->create();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attendeeAttributes
     * @param  array<string, mixed>  $registrationAttributes
     */
    private function participant(
        Event $event,
        array $attendeeAttributes = [],
        array $registrationAttributes = [],
        string $status = 'confirmed',
    ): Registration {
        $attendee = User::factory()->create($attendeeAttributes);

        return Registration::factory()
            ->when($status === 'cancelled', fn ($factory) => $factory->cancelled())
            ->create(array_merge([
                'event_id' => $event->id,
                'attendee_id' => $attendee->id,
            ], $registrationAttributes));
    }
}
