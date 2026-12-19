<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminEventModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_review_events_with_counts_and_recent_cancellation_activity(): void
    {
        $admin = User::factory()->platformAdmin()->create(['name' => 'Admin One']);
        $organizerUser = User::factory()->create([
            'name' => 'Maya Owner',
            'email' => 'maya@example.com',
        ]);
        $organizerProfile = OrganizerProfile::factory()->for($organizerUser)->create([
            'display_name' => 'Maya Studio',
        ]);

        $published = Event::factory()
            ->published()
            ->for($organizerProfile, 'organizerProfile')
            ->create([
                'title' => 'Jazz Night',
                'slug' => 'jazz-night',
                'timezone' => 'Asia/Jakarta',
            ]);
        $draft = Event::factory()
            ->for($organizerProfile, 'organizerProfile')
            ->create([
                'title' => 'Draft Workshop',
                'slug' => 'draft-workshop',
            ]);

        Registration::factory()->create(['event_id' => $published->id]);
        Registration::factory()->cancelled()->create(['event_id' => $published->id]);

        ActivityLog::factory()->create([
            'actor_id' => $admin->id,
            'event_id' => $published->id,
            'action' => 'event.cancelled',
            'subject_type' => Event::class,
            'subject_id' => $published->id,
            'metadata' => [
                'reason' => 'Misleading listing',
                'previous_status' => 'published',
                'status' => 'cancelled',
            ],
        ]);

        $publishedStartsAt = $published->starts_at
            ?->copy()
            ->setTimezone('Asia/Jakarta')
            ->format('M j, Y g:i A');

        $this->actingAs($admin)
            ->get('/admin/events')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/events/Index')
                ->has('events.data', 2)
                ->where('events.data.0.id', $draft->id)
                ->where('events.data.0.title', 'Draft Workshop')
                ->where('events.data.0.status', 'draft')
                ->where('events.data.0.status_label', 'Draft')
                ->where('events.data.0.event_type', 'in_person')
                ->where('events.data.0.event_type_label', 'In person')
                ->where('events.data.0.organizer_name', 'Maya Studio')
                ->where('events.data.0.organizer_email', 'maya@example.com')
                ->where('events.data.0.registrations_count', 0)
                ->where('events.data.0.confirmed_registrations_count', 0)
                ->where('events.data.0.can_cancel', true)
                ->where('events.data.1.id', $published->id)
                ->where('events.data.1.title', 'Jazz Night')
                ->where('events.data.1.status', 'published')
                ->where('events.data.1.starts_at_display', $publishedStartsAt)
                ->where('events.data.1.registrations_count', 2)
                ->where('events.data.1.confirmed_registrations_count', 1)
                ->where('events.data.1.can_cancel', true)
                ->where('filters.q', '')
                ->where('filters.status', null)
                ->where('activity.0.actor_name', 'Admin One')
                ->where('activity.0.action', 'event.cancelled')
                ->where('activity.0.action_label', 'Cancelled')
                ->where('activity.0.subject_label', 'Jazz Night')
                ->where('activity.0.detail', 'Misleading listing')
                ->where('timezone', config('app.timezone'))
            );
    }

    public function test_event_review_filters_by_search_term_and_status(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $organizerUser = User::factory()->create(['email' => 'maya@example.com']);
        $organizerProfile = OrganizerProfile::factory()->for($organizerUser)->create();

        $jazz = Event::factory()
            ->published()
            ->for($organizerProfile, 'organizerProfile')
            ->create(['title' => 'Jazz Night', 'slug' => 'jazz-night']);
        $workshop = Event::factory()
            ->for($organizerProfile, 'organizerProfile')
            ->create(['title' => 'Draft Workshop', 'slug' => 'draft-workshop']);

        $this->actingAs($admin)
            ->get('/admin/events?q=Jazz')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.q', 'Jazz')
                ->has('events.data', 1)
                ->where('events.data.0.id', $jazz->id)
            );

        $this->actingAs($admin)
            ->get('/admin/events?q=maya%40example.com')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 2)
                ->where('events.data.0.id', $workshop->id)
                ->where('events.data.1.id', $jazz->id)
            );

        $this->actingAs($admin)
            ->get('/admin/events?status=published')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.status', 'published')
                ->has('events.data', 1)
                ->where('events.data.0.id', $jazz->id)
            );

        $this->actingAs($admin)
            ->get('/admin/events?status=draft')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.status', 'draft')
                ->has('events.data', 1)
                ->where('events.data.0.id', $workshop->id)
            );

        $this->actingAs($admin)
            ->from('/admin/events')
            ->get('/admin/events?status=archived')
            ->assertRedirect('/admin/events')
            ->assertSessionHasErrors('status');
    }

    public function test_platform_admin_can_cancel_a_published_event_with_reason_and_audit_log(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $event = Event::factory()->published()->create();
        $publishedAt = $event->published_at;

        $this->actingAs($admin)
            ->post("/admin/events/{$event->id}/cancel", [
                'reason' => '  Misleading listing  ',
            ])
            ->assertRedirect('/admin/events')
            ->assertSessionHas('success', 'Event cancelled.');

        $event->refresh();

        $this->assertSame(EventStatus::Cancelled, $event->status);
        $this->assertNotNull($event->cancelled_at);
        $this->assertTrue($event->published_at->equalTo($publishedAt));

        $log = ActivityLog::query()->sole();
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame($event->id, $log->event_id);
        $this->assertSame('event.cancelled', $log->action);
        $this->assertSame(Event::class, $log->subject_type);
        $this->assertSame($event->id, $log->subject_id);
        $this->assertSame('Misleading listing', $log->metadata['reason']);
        $this->assertSame('published', $log->metadata['previous_status']);
        $this->assertSame('cancelled', $log->metadata['status']);
    }

    public function test_platform_admin_can_cancel_a_draft_event_with_reason(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $event = Event::factory()->create();

        $this->actingAs($admin)
            ->post("/admin/events/{$event->id}/cancel", ['reason' => 'Incomplete details'])
            ->assertRedirect('/admin/events');

        $event->refresh();

        $this->assertSame(EventStatus::Cancelled, $event->status);
        $this->assertNotNull($event->cancelled_at);
        $this->assertNull($event->published_at);

        $log = ActivityLog::query()->sole();
        $this->assertSame('draft', $log->metadata['previous_status']);
        $this->assertSame('Incomplete details', $log->metadata['reason']);
    }

    public function test_event_moderation_requires_a_reason_within_the_limit(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $event = Event::factory()->published()->create();

        foreach (['', '   ', str_repeat('a', 501)] as $reason) {
            $this->actingAs($admin)
                ->from('/admin/events')
                ->post("/admin/events/{$event->id}/cancel", ['reason' => $reason])
                ->assertRedirect('/admin/events')
                ->assertSessionHasErrors('reason');
        }

        $this->assertSame(EventStatus::Published, $event->fresh()->status);
        $this->assertNull($event->fresh()->cancelled_at);
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_terminal_events_cannot_be_cancelled_through_moderation(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $cancelled = Event::factory()
            ->published()
            ->create(['status' => EventStatus::Cancelled, 'cancelled_at' => now()]);
        $completed = Event::factory()
            ->published()
            ->create(['status' => EventStatus::Completed]);

        foreach ([$cancelled, $completed] as $event) {
            $this->actingAs($admin)
                ->post("/admin/events/{$event->id}/cancel", ['reason' => 'No longer allowed'])
                ->assertForbidden();
        }

        $this->assertSame(EventStatus::Cancelled, $cancelled->fresh()->status);
        $this->assertSame(EventStatus::Completed, $completed->fresh()->status);
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_only_platform_admins_can_access_and_use_event_moderation(): void
    {
        $event = Event::factory()->published()->create();
        $organizer = User::factory()->create();
        OrganizerProfile::factory()->for($organizer)->create();

        $this->get('/admin/events')->assertRedirect('/login');
        $this->post("/admin/events/{$event->id}/cancel", ['reason' => 'Guest attempt'])
            ->assertRedirect('/login');

        $unverifiedAdmin = User::factory()->platformAdmin()->unverified()->create();
        $this->actingAs($unverifiedAdmin)->get('/admin/events')->assertRedirect('/email/verify');
        $this->actingAs($unverifiedAdmin)
            ->post("/admin/events/{$event->id}/cancel", ['reason' => 'Unverified attempt'])
            ->assertRedirect('/email/verify');

        foreach ([User::factory()->create(), $organizer] as $user) {
            $this->actingAs($user)->get('/admin/events')->assertForbidden();
            $this->actingAs($user)
                ->post("/admin/events/{$event->id}/cancel", ['reason' => 'Forbidden attempt'])
                ->assertForbidden();
        }

        $this->assertSame(EventStatus::Published, $event->fresh()->status);
        $this->assertNull($event->fresh()->cancelled_at);
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_unknown_events_return_not_found_for_platform_admins(): void
    {
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->post('/admin/events/999999/cancel', ['reason' => 'Missing event'])
            ->assertNotFound();
    }
}
