<?php

namespace Tests\Feature;

use App\Models\CheckIn;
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

class EventAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizer_sees_event_scoped_analytics_from_persisted_data(): void
    {
        $owner = $this->organizer();
        $event = Event::factory()->published()->for($owner->organizerProfile, 'organizerProfile')->create([
            'title' => 'Campus Hackathon',
            'timezone' => 'Asia/Jakarta',
            'venue_name' => 'Main Hall',
            'capacity' => 10,
            'online_url' => 'https://secret.example.com/join',
            'starts_at' => Carbon::parse('2026-12-20 03:00:00', 'UTC'),
        ]);

        $confirmedValid = $this->registration($event);
        $validTicket = Ticket::factory()->create(['registration_id' => $confirmedValid->id]);

        $confirmedCheckedIn = $this->registration($event);
        $checkedInTicket = Ticket::factory()->checkedIn()->create(['registration_id' => $confirmedCheckedIn->id]);
        CheckIn::factory()->create([
            'ticket_id' => $checkedInTicket->id,
            'event_id' => $event->id,
            'checked_in_by' => $owner->id,
        ]);

        $cancelled = $this->registration($event, 'cancelled');
        Ticket::factory()->revoked()->create(['registration_id' => $cancelled->id]);

        $otherEvent = Event::factory()->published()->create(['title' => 'Other Event']);
        $otherRegistration = $this->registration($otherEvent);
        $otherTicket = Ticket::factory()->create(['registration_id' => $otherRegistration->id]);
        CheckIn::factory()->create([
            'ticket_id' => $otherTicket->id,
            'event_id' => $otherEvent->id,
        ]);

        $response = $this->actingAs($owner)
            ->get("/organizer/events/{$event->id}/analytics")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/events/Analytics')
                ->where('event.id', $event->id)
                ->where('event.title', 'Campus Hackathon')
                ->where('event.status', 'published')
                ->where('event.status_label', 'Published')
                ->where('event.timezone', 'Asia/Jakarta')
                ->where('event.venue', 'Main Hall')
                ->where('event.starts_at_display', 'Dec 20, 2026 10:00 AM')
                ->where('registrations.total', 3)
                ->where('registrations.confirmed', 2)
                ->where('registrations.cancelled', 1)
                ->where('capacity.total', 10)
                ->where('capacity.used', 2)
                ->where('capacity.utilization_percent', 20)
                ->where('tickets.total', 3)
                ->where('tickets.valid', 1)
                ->where('tickets.checked_in', 1)
                ->where('tickets.revoked', 1)
                ->where('check_ins.total', 1)
                ->where('check_ins.rate_percent', 50)
            );

        $response->assertDontSee($validTicket->qr_token_hash, false);
        $response->assertDontSee('secret.example.com');
        $response->assertDontSee('Other Event');
    }

    public function test_empty_event_reports_zero_metrics_and_unavailable_rates(): void
    {
        $owner = $this->organizer();
        $event = Event::factory()->for($owner->organizerProfile, 'organizerProfile')->create([
            'title' => 'Draft Meetup',
            'capacity' => null,
        ]);

        $this->actingAs($owner)
            ->get("/organizer/events/{$event->id}/analytics")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/events/Analytics')
                ->where('event.status', 'draft')
                ->where('registrations.total', 0)
                ->where('registrations.confirmed', 0)
                ->where('registrations.cancelled', 0)
                ->where('capacity.total', null)
                ->where('capacity.used', 0)
                ->where('capacity.utilization_percent', null)
                ->where('tickets.total', 0)
                ->where('tickets.valid', 0)
                ->where('tickets.checked_in', 0)
                ->where('tickets.revoked', 0)
                ->where('check_ins.total', 0)
                ->where('check_ins.rate_percent', null)
            );
    }

    public function test_other_organizers_staff_and_unassigned_users_cannot_view_analytics(): void
    {
        $owner = $this->organizer();
        $event = Event::factory()->for($owner->organizerProfile, 'organizerProfile')->create([
            'title' => 'Private Event',
        ]);
        $this->registration($event);

        $this->actingAs($this->organizer())
            ->get("/organizer/events/{$event->id}/analytics")
            ->assertForbidden()
            ->assertDontSee('Private Event');

        $staff = User::factory()->create();
        EventStaff::factory()->create([
            'event_id' => $event->id,
            'user_id' => $staff->id,
            'assigned_by' => $owner->id,
        ]);
        $this->actingAs($staff)
            ->get("/organizer/events/{$event->id}/analytics")
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->get("/organizer/events/{$event->id}/analytics")
            ->assertForbidden();
    }

    public function test_platform_admin_can_view_any_events_analytics(): void
    {
        $event = Event::factory()->create(['capacity' => 4]);
        $registration = $this->registration($event);
        Ticket::factory()->create(['registration_id' => $registration->id]);

        $this->actingAs(User::factory()->platformAdmin()->create())
            ->get("/organizer/events/{$event->id}/analytics")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/events/Analytics')
                ->where('event.id', $event->id)
                ->where('registrations.confirmed', 1)
                ->where('capacity.utilization_percent', 25)
                ->where('tickets.valid', 1)
            );
    }

    public function test_analytics_rejects_unknown_events_guests_and_unverified_users(): void
    {
        $owner = $this->organizer();
        $event = Event::factory()->for($owner->organizerProfile, 'organizerProfile')->create();
        $unverified = User::factory()->unverified()->create();
        OrganizerProfile::factory()->for($unverified)->create();

        $this->get("/organizer/events/{$event->id}/analytics")->assertRedirect('/login');

        $this->actingAs($owner)
            ->get('/organizer/events/999999/analytics')
            ->assertNotFound();

        $this->actingAs($unverified)
            ->get("/organizer/events/{$event->id}/analytics")
            ->assertRedirect('/email/verify');
    }

    private function organizer(): User
    {
        $user = User::factory()->create();
        OrganizerProfile::factory()->for($user)->create();

        return $user;
    }

    private function registration(Event $event, string $status = 'confirmed'): Registration
    {
        return Registration::factory()
            ->when($status === 'cancelled', fn ($factory) => $factory->cancelled())
            ->create(['event_id' => $event->id]);
    }
}
