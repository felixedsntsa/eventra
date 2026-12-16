<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\CheckIn;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OrganizerDashboardMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_reports_metrics_scoped_to_the_organizers_events(): void
    {
        $owner = $this->organizer();
        $event = Event::factory()->published()->for($owner->organizerProfile, 'organizerProfile')->create([
            'capacity' => 10,
        ]);
        $confirmed = $this->confirmedRegistration($event);
        Registration::factory()->cancelled()->create(['event_id' => $event->id]);
        $this->checkIn($confirmed, $event, $owner);

        $otherOrganizer = $this->organizer();
        $otherEvent = Event::factory()->published()->for($otherOrganizer->organizerProfile, 'organizerProfile')->create([
            'capacity' => 50,
        ]);
        $otherRegistration = $this->confirmedRegistration($otherEvent);
        $this->checkIn($otherRegistration, $otherEvent, $otherOrganizer);

        $this->actingAs($owner)
            ->get('/organizer')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/Dashboard')
                ->where('events.total', 1)
                ->where('events.published', 1)
                ->where('registrations.confirmed', 1)
                ->where('check_ins.total', 1)
                ->where('capacity.total', 10)
                ->where('capacity.used', 1)
                ->where('capacity.utilization_percent', 10)
            );
    }

    public function test_capacity_utilization_ignores_cancelled_events_and_events_without_capacity(): void
    {
        $owner = $this->organizer();

        $capacityEvent = Event::factory()->published()->for($owner->organizerProfile, 'organizerProfile')->create([
            'capacity' => 20,
        ]);
        foreach (range(1, 3) as $ignored) {
            $this->confirmedRegistration($capacityEvent);
        }

        $uncappedEvent = Event::factory()->published()->for($owner->organizerProfile, 'organizerProfile')->create([
            'capacity' => null,
        ]);
        $this->confirmedRegistration($uncappedEvent);

        $cancelledEvent = Event::factory()->for($owner->organizerProfile, 'organizerProfile')->create([
            'capacity' => 100,
            'status' => EventStatus::Cancelled,
        ]);
        $this->confirmedRegistration($cancelledEvent);

        $this->actingAs($owner)
            ->get('/organizer')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('registrations.confirmed', 5)
                ->where('capacity.total', 20)
                ->where('capacity.used', 3)
                ->where('capacity.utilization_percent', 15)
            );
    }

    public function test_empty_dashboard_reports_zero_metrics_and_no_utilization(): void
    {
        $owner = $this->organizer();

        $this->actingAs($owner)
            ->get('/organizer')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/Dashboard')
                ->where('events.total', 0)
                ->where('events.published', 0)
                ->where('registrations.confirmed', 0)
                ->where('check_ins.total', 0)
                ->where('capacity.total', 0)
                ->where('capacity.used', 0)
                ->where('capacity.utilization_percent', null)
            );
    }

    private function confirmedRegistration(Event $event): Registration
    {
        return Registration::factory()->create([
            'event_id' => $event->id,
            'status' => RegistrationStatus::Confirmed,
        ]);
    }

    private function checkIn(Registration $registration, Event $event, User $actor): CheckIn
    {
        $ticket = Ticket::factory()->create(['registration_id' => $registration->id]);

        return CheckIn::factory()->create([
            'ticket_id' => $ticket->id,
            'event_id' => $event->id,
            'checked_in_by' => $actor->id,
        ]);
    }

    private function organizer(): User
    {
        $user = User::factory()->create();
        OrganizerProfile::factory()->for($user)->create();

        return $user;
    }
}
