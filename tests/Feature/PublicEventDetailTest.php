<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Category;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicEventDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_event_detail_shows_public_information(): void
    {
        $category = Category::factory()->create(['name' => 'Technology', 'slug' => 'technology']);
        $event = Event::factory()->published()->create([
            'title' => 'Campus Hackathon',
            'slug' => 'campus-hackathon',
            'summary' => 'Build something useful in one weekend.',
            'description' => 'A weekend of building, learning, and shipping.',
            'category_id' => $category->id,
            'venue_name' => 'Main Hall',
            'venue_address' => 'Jl. Sudirman 1, Jakarta',
            'timezone' => 'Asia/Jakarta',
            'capacity' => 120,
            'starts_at' => now()->addWeeks(2),
        ]);

        $this->get('/events/campus-hackathon')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('events/Show')
                ->where('event.slug', 'campus-hackathon')
                ->where('event.title', 'Campus Hackathon')
                ->where('event.summary', 'Build something useful in one weekend.')
                ->where('event.description', 'A weekend of building, learning, and shipping.')
                ->where('event.category.name', 'Technology')
                ->where('event.event_type', 'in_person')
                ->where('event.status', 'published')
                ->where('event.venue_name', 'Main Hall')
                ->where('event.venue_address', 'Jl. Sudirman 1, Jakarta')
                ->where('event.timezone', 'Asia/Jakarta')
                ->where('event.capacity', 120)
                ->where('event.starts_at_display', $event->starts_at->copy()->setTimezone('Asia/Jakarta')->format('D, M j, Y g:i A'))
                ->missing('event.online_url')
            );
    }

    public function test_event_detail_shares_the_organizer_display_name(): void
    {
        $event = Event::factory()->published()->create();
        $event->organizerProfile->update([
            'display_name' => 'Eventra Community',
            'description' => 'We host free community events.',
        ]);

        $this->get('/events/'.$event->slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.organizer.display_name', 'Eventra Community')
                ->where('event.organizer.description', 'We host free community events.')
            );
    }

    public function test_online_event_does_not_expose_joining_instructions(): void
    {
        $event = Event::factory()->published()->online()->create([
            'online_url' => 'https://meet.example.com/secret-room',
        ]);

        $this->get('/events/'.$event->slug)
            ->assertOk()
            ->assertDontSee('secret-room')
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.event_type', 'online')
                ->missing('event.online_url')
            );
    }

    public function test_draft_event_is_not_publicly_visible(): void
    {
        $event = Event::factory()->create(['status' => EventStatus::Draft]);

        $this->get('/events/'.$event->slug)->assertNotFound();
    }

    public function test_completed_event_is_not_publicly_visible(): void
    {
        $event = Event::factory()->published()->create(['status' => EventStatus::Completed]);

        $this->get('/events/'.$event->slug)->assertNotFound();
    }

    public function test_cancelled_event_that_was_never_published_is_not_publicly_visible(): void
    {
        $event = Event::factory()->create([
            'status' => EventStatus::Cancelled,
            'cancelled_at' => now(),
            'published_at' => null,
        ]);

        $this->get('/events/'.$event->slug)->assertNotFound();
    }

    public function test_cancelled_event_remains_visible_with_cancelled_status(): void
    {
        $event = Event::factory()->published()->create([
            'status' => EventStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        $this->get('/events/'.$event->slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.status', 'cancelled')
                ->where('event.registration_status', 'cancelled')
                ->where('event.registration_status_label', 'Event cancelled')
            );
    }

    public function test_registration_status_is_open_within_the_window(): void
    {
        $event = Event::factory()->published()->create([
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addDay(),
        ]);

        $this->get('/events/'.$event->slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.registration_status', 'open')
                ->where('event.registration_status_label', 'Registration is open')
            );
    }

    public function test_registration_status_reports_not_open_before_the_window(): void
    {
        $event = Event::factory()->published()->create([
            'registration_opens_at' => now()->addWeek(),
            'registration_closes_at' => now()->addWeeks(2),
        ]);

        $this->get('/events/'.$event->slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.registration_status', 'not_open')
            );
    }

    public function test_registration_status_reports_closed_after_the_window(): void
    {
        $event = Event::factory()->published()->create([
            'registration_opens_at' => now()->subWeeks(2),
            'registration_closes_at' => now()->subDay(),
        ]);

        $this->get('/events/'.$event->slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.registration_status', 'closed')
                ->where('event.registration_status_label', 'Registration closed')
            );
    }

    public function test_registration_is_unavailable_without_a_registration_window(): void
    {
        $event = Event::factory()->published()->create([
            'registration_opens_at' => null,
            'registration_closes_at' => null,
        ]);

        $this->get('/events/'.$event->slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.registration_status', 'closed')
                ->where('event.registration_status_label', 'Registration is not available')
            );
    }

    public function test_registration_status_is_closed_after_the_event_has_ended(): void
    {
        $event = Event::factory()->published()->create([
            'starts_at' => now()->subHours(3),
            'ends_at' => now()->subHour(),
            'registration_opens_at' => now()->subDays(2),
            'registration_closes_at' => now()->addDay(),
        ]);

        $this->get('/events/'.$event->slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.registration_status', 'closed')
                ->where('event.registration_status_label', 'Event has ended')
            );
    }

    public function test_registration_status_reports_full_when_capacity_is_reached(): void
    {
        $event = Event::factory()->published()->create([
            'capacity' => 1,
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addDay(),
        ]);
        Registration::factory()->create(['event_id' => $event->id]);

        $this->get('/events/'.$event->slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.registration_status', 'closed')
                ->where('event.registration_status_label', 'Event is full')
            );
    }

    public function test_cancelled_registrations_do_not_make_the_event_full(): void
    {
        $event = Event::factory()->published()->create([
            'capacity' => 1,
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addDay(),
        ]);
        Registration::factory()->cancelled()->create(['event_id' => $event->id]);

        $this->get('/events/'.$event->slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('event.registration_status', 'open')
                ->where('event.registration_status_label', 'Registration is open')
            );
    }

    public function test_unknown_slug_returns_not_found(): void
    {
        $this->get('/events/does-not-exist')->assertNotFound();
    }

    public function test_listing_cards_link_to_the_event_detail(): void
    {
        $event = Event::factory()->published()->create([
            'starts_at' => now()->addWeek(),
            'ends_at' => now()->addWeek()->addHours(3),
        ]);

        $this->get('/events')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 1)
                ->where('events.data.0.slug', $event->slug)
                ->where('events.data.0.event_type', EventType::InPerson->value)
            );
    }
}
