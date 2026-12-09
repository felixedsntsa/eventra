<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PlatformAdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_access_the_admin_dashboard(): void
    {
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/Dashboard'));
    }

    public function test_regular_users_cannot_access_the_admin_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_unverified_platform_admins_are_sent_to_email_verification(): void
    {
        $admin = User::factory()->platformAdmin()->unverified()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertRedirect('/email/verify');
    }
}
