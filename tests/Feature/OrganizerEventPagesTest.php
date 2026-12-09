<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OrganizerEventPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_index_lists_only_the_organizers_events(): void
    {
        $user = $this->organizer();

        Event::factory()
            ->for($user->organizerProfile, 'organizerProfile')
            ->create(['title' => 'My Event']);
        Event::factory()->create(['title' => 'Another Organizer Event']);

        $this->actingAs($user)
            ->get('/organizer/events')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/events/Index')
                ->has('events.data', 1)
                ->where('events.data.0.title', 'My Event')
                ->where('events.total', 1)
            );
    }

    public function test_event_index_redirects_to_onboarding_without_a_profile(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/organizer/events')
            ->assertRedirect('/organizer/onboarding');
    }

    public function test_create_page_renders_active_categories_only(): void
    {
        $user = $this->organizer();
        $active = Category::factory()->create(['name' => 'Active Category']);
        Category::factory()->inactive()->create(['name' => 'Inactive Category']);

        $this->actingAs($user)
            ->get('/organizer/events/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/events/Create')
                ->has('categories', 1)
                ->where('categories.0.id', $active->id)
            );
    }

    public function test_create_page_redirects_to_onboarding_without_a_profile(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/organizer/events/create')
            ->assertRedirect('/organizer/onboarding');
    }

    public function test_edit_page_renders_schedule_in_the_event_timezone(): void
    {
        $user = $this->organizer();
        $event = Event::factory()
            ->for($user->organizerProfile, 'organizerProfile')
            ->create([
                'timezone' => 'Asia/Jakarta',
                'starts_at' => Carbon::parse('2026-12-20 03:00:00', 'UTC'),
                'ends_at' => Carbon::parse('2026-12-20 11:00:00', 'UTC'),
            ]);

        $this->actingAs($user)
            ->get("/organizer/events/{$event->id}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/events/Edit')
                ->where('event.id', $event->id)
                ->where('event.starts_at_local', '2026-12-20T10:00')
                ->where('event.ends_at_local', '2026-12-20T18:00')
                ->has('categories')
            );
    }

    public function test_another_organizer_cannot_open_the_edit_page(): void
    {
        $event = Event::factory()->create();
        $intruder = $this->organizer();

        $this->actingAs($intruder)
            ->get("/organizer/events/{$event->id}/edit")
            ->assertForbidden();
    }

    public function test_cancelled_event_cannot_be_opened_in_the_editor_by_its_owner(): void
    {
        $user = $this->organizer();
        $event = Event::factory()
            ->for($user->organizerProfile, 'organizerProfile')
            ->create([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);

        $this->actingAs($user)
            ->get("/organizer/events/{$event->id}/edit")
            ->assertForbidden();
    }

    public function test_dashboard_reports_event_totals_and_links_to_event_management(): void
    {
        $user = $this->organizer();

        Event::factory()
            ->for($user->organizerProfile, 'organizerProfile')
            ->create();
        Event::factory()
            ->published()
            ->for($user->organizerProfile, 'organizerProfile')
            ->create();

        $this->actingAs($user)
            ->get('/organizer')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/Dashboard')
                ->where('events.total', 2)
                ->where('events.published', 1)
            );
    }

    public function test_guests_are_redirected_from_event_pages(): void
    {
        $event = Event::factory()->create();

        $this->get('/organizer/events')->assertRedirect('/login');
        $this->get('/organizer/events/create')->assertRedirect('/login');
        $this->get("/organizer/events/{$event->id}/edit")->assertRedirect('/login');
    }

    public function test_unverified_organizers_are_redirected_from_event_pages(): void
    {
        $user = User::factory()->unverified()->create();
        OrganizerProfile::factory()->for($user)->create();

        $this->actingAs($user)
            ->get('/organizer/events')
            ->assertRedirect('/email/verify');
    }

    public function test_publish_errors_redirect_back_to_the_editor(): void
    {
        $user = $this->organizer();
        $event = Event::factory()
            ->for($user->organizerProfile, 'organizerProfile')
            ->create(['description' => null]);

        $this->actingAs($user)
            ->from("/organizer/events/{$event->id}/edit")
            ->post("/organizer/events/{$event->id}/publish")
            ->assertRedirect("/organizer/events/{$event->id}/edit")
            ->assertSessionHasErrors('description');
    }

    private function organizer(): User
    {
        $user = User::factory()->create();
        OrganizerProfile::factory()->for($user)->create();

        return $user;
    }
}
