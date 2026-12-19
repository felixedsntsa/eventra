<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\OrganizerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminUserModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_review_users_with_status_flags_and_recent_activity(): void
    {
        $admin = User::factory()->platformAdmin()->create(['name' => 'Admin One']);
        $active = User::factory()->create([
            'name' => 'Active User',
            'email' => 'active@example.com',
        ]);
        OrganizerProfile::factory()->for($active)->create(['display_name' => 'Active Studio']);
        $suspended = User::factory()->suspended()->create([
            'name' => 'Suspended User',
            'email' => 'suspended@example.com',
        ]);
        $otherAdmin = User::factory()->platformAdmin()->create(['name' => 'Admin Two']);

        ActivityLog::factory()->create([
            'actor_id' => $admin->id,
            'action' => 'user.suspended',
            'subject_type' => User::class,
            'subject_id' => $suspended->id,
            'metadata' => [
                'reason' => 'Policy violation',
                'suspended_at' => $suspended->suspended_at?->toIso8601String(),
            ],
        ]);

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/users/Index')
                ->has('users.data', 4)
                ->where('users.data.0.id', $otherAdmin->id)
                ->where('users.data.0.name', 'Admin Two')
                ->where('users.data.0.is_platform_admin', true)
                ->where('users.data.0.can_moderate', false)
                ->where('users.data.0.is_self', false)
                ->where('users.data.1.id', $suspended->id)
                ->where('users.data.1.name', 'Suspended User')
                ->where('users.data.1.email', 'suspended@example.com')
                ->where('users.data.1.is_suspended', true)
                ->where('users.data.1.suspension_reason', 'Policy violation')
                ->where('users.data.1.can_moderate', true)
                ->where('users.data.2.id', $active->id)
                ->where('users.data.2.is_suspended', false)
                ->where('users.data.2.has_organizer_profile', true)
                ->where('users.data.2.can_moderate', true)
                ->where('users.data.3.id', $admin->id)
                ->where('users.data.3.is_self', true)
                ->where('users.data.3.can_moderate', false)
                ->where('filters.q', '')
                ->where('filters.status', null)
                ->where('activity.0.actor_name', 'Admin One')
                ->where('activity.0.action', 'user.suspended')
                ->where('activity.0.action_label', 'Suspended')
                ->where('activity.0.subject_label', 'Suspended User')
                ->where('activity.0.detail', 'Policy violation')
                ->where('timezone', config('app.timezone'))
            );
    }

    public function test_user_review_filters_by_search_term_and_status(): void
    {
        $admin = User::factory()->platformAdmin()->create(['name' => 'Admin One']);
        $active = User::factory()->create([
            'name' => 'Active Attendee',
            'email' => 'active@example.com',
        ]);
        $suspended = User::factory()->suspended()->create([
            'name' => 'Suspended Attendee',
            'email' => 'suspended@example.com',
        ]);

        $this->actingAs($admin)
            ->get('/admin/users?q=suspended%40example.com')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.q', 'suspended@example.com')
                ->has('users.data', 1)
                ->where('users.data.0.id', $suspended->id)
            );

        $this->actingAs($admin)
            ->get('/admin/users?q=Active')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.id', $active->id)
            );

        $this->actingAs($admin)
            ->get('/admin/users?status=suspended')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.status', 'suspended')
                ->has('users.data', 1)
                ->where('users.data.0.id', $suspended->id)
            );

        $this->actingAs($admin)
            ->get('/admin/users?status=active')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.status', 'active')
                ->has('users.data', 2)
                ->where('users.data.0.id', $active->id)
                ->where('users.data.1.id', $admin->id)
            );

        $this->actingAs($admin)
            ->from('/admin/users')
            ->get('/admin/users?status=deleted')
            ->assertRedirect('/admin/users')
            ->assertSessionHasErrors('status');
    }

    public function test_platform_admin_can_suspend_a_user_with_reason_and_audit_log(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $target = User::factory()->create(['name' => 'Rule Breaker']);

        $this->actingAs($admin)
            ->post("/admin/users/{$target->id}/suspend", [
                'reason' => '  Spamming attendees  ',
            ])
            ->assertRedirect('/admin/users')
            ->assertSessionHas('success', 'User suspended.');

        $target->refresh();

        $this->assertNotNull($target->suspended_at);
        $this->assertTrue($target->isSuspended());
        $this->assertSame('Spamming attendees', $target->suspension_reason);

        $log = ActivityLog::query()->sole();
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertNull($log->event_id);
        $this->assertSame('user.suspended', $log->action);
        $this->assertSame(User::class, $log->subject_type);
        $this->assertSame($target->id, $log->subject_id);
        $this->assertSame('Spamming attendees', $log->metadata['reason']);
        $this->assertSame($target->suspended_at->toIso8601String(), $log->metadata['suspended_at']);

        $this->actingAs($admin)
            ->post("/admin/users/{$target->id}/suspend", ['reason' => 'Duplicate request'])
            ->assertRedirect('/admin/users')
            ->assertSessionHas('success', 'User suspended.');

        $this->assertSame(1, ActivityLog::query()->count());
    }

    public function test_platform_admin_can_reinstate_a_suspended_user_with_audit_log(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $target = User::factory()->suspended()->create([
            'suspension_reason' => 'Policy violation',
        ]);
        $previousSuspendedAt = $target->suspended_at;

        $this->actingAs($admin)
            ->post("/admin/users/{$target->id}/reinstate")
            ->assertRedirect('/admin/users')
            ->assertSessionHas('success', 'User reinstated.');

        $target->refresh();

        $this->assertNull($target->suspended_at);
        $this->assertNull($target->suspension_reason);
        $this->assertFalse($target->isSuspended());

        $log = ActivityLog::query()->sole();
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertNull($log->event_id);
        $this->assertSame('user.reinstated', $log->action);
        $this->assertSame(User::class, $log->subject_type);
        $this->assertSame($target->id, $log->subject_id);
        $this->assertSame('Policy violation', $log->metadata['previous_reason']);
        $this->assertSame($previousSuspendedAt?->toIso8601String(), $log->metadata['previous_suspended_at']);
        $this->assertArrayHasKey('reinstated_at', $log->metadata);

        $this->actingAs($admin)
            ->post("/admin/users/{$target->id}/reinstate")
            ->assertRedirect('/admin/users')
            ->assertSessionHas('success', 'User reinstated.');

        $this->assertSame(1, ActivityLog::query()->count());
    }

    public function test_user_suspension_requires_a_reason_within_the_limit(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $target = User::factory()->create();

        foreach (['', '   ', str_repeat('a', 501)] as $reason) {
            $this->actingAs($admin)
                ->from('/admin/users')
                ->post("/admin/users/{$target->id}/suspend", ['reason' => $reason])
                ->assertRedirect('/admin/users')
                ->assertSessionHasErrors('reason');
        }

        $target->refresh();

        $this->assertNull($target->suspended_at);
        $this->assertNull($target->suspension_reason);
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_platform_admins_cannot_suspend_or_reinstate_themselves_or_other_admins(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $otherAdmin = User::factory()->platformAdmin()->create();

        foreach ([$admin, $otherAdmin] as $target) {
            $this->actingAs($admin)
                ->post("/admin/users/{$target->id}/suspend", ['reason' => 'Not allowed'])
                ->assertForbidden();

            $this->actingAs($admin)
                ->post("/admin/users/{$target->id}/reinstate")
                ->assertForbidden();
        }

        $this->assertNull($admin->fresh()->suspended_at);
        $this->assertNull($otherAdmin->fresh()->suspended_at);
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_only_platform_admins_can_access_and_use_user_moderation(): void
    {
        $target = User::factory()->create();
        $organizer = User::factory()->create();
        OrganizerProfile::factory()->for($organizer)->create();

        $this->get('/admin/users')->assertRedirect('/login');
        $this->post("/admin/users/{$target->id}/suspend", ['reason' => 'Guest attempt'])
            ->assertRedirect('/login');
        $this->post("/admin/users/{$target->id}/reinstate")->assertRedirect('/login');

        $unverifiedAdmin = User::factory()->platformAdmin()->unverified()->create();
        $this->actingAs($unverifiedAdmin)->get('/admin/users')->assertRedirect('/email/verify');
        $this->actingAs($unverifiedAdmin)
            ->post("/admin/users/{$target->id}/suspend", ['reason' => 'Unverified attempt'])
            ->assertRedirect('/email/verify');

        foreach ([User::factory()->create(), $organizer] as $user) {
            $this->actingAs($user)->get('/admin/users')->assertForbidden();
            $this->actingAs($user)
                ->post("/admin/users/{$target->id}/suspend", ['reason' => 'Forbidden attempt'])
                ->assertForbidden();
            $this->actingAs($user)
                ->post("/admin/users/{$target->id}/reinstate")
                ->assertForbidden();
        }

        $this->assertNull($target->fresh()->suspended_at);
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_unknown_users_return_not_found_for_platform_admins(): void
    {
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->post('/admin/users/999999/suspend', ['reason' => 'Missing user'])
            ->assertNotFound();

        $this->actingAs($admin)
            ->post('/admin/users/999999/reinstate')
            ->assertNotFound();
    }

    public function test_moderation_fields_are_not_mass_assignable(): void
    {
        $user = new User;

        $this->assertFalse($user->isFillable('is_platform_admin'));
        $this->assertFalse($user->isFillable('suspended_at'));
        $this->assertFalse($user->isFillable('suspension_reason'));
    }
}
