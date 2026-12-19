<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuspendedAccountAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_suspended_user_cannot_sign_in_with_valid_credentials(): void
    {
        $user = User::factory()->suspended()->create([
            'email' => 'suspended@example.com',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertSessionHasErrors([
                'email' => 'This account has been suspended.',
            ]);

        $this->assertGuest();
    }

    public function test_suspended_user_with_an_active_session_is_logged_out_on_the_next_request(): void
    {
        $user = User::factory()->suspended()->create();

        $this->actingAs($user)
            ->get('/organizer')
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'email' => 'This account has been suspended.',
            ]);

        $this->assertGuest();
    }

    public function test_suspended_user_cannot_keep_using_protected_pages(): void
    {
        $user = User::factory()->suspended()->create();

        foreach (['/', '/events', '/login', '/admin'] as $path) {
            $this->actingAs($user)
                ->get($path)
                ->assertRedirect('/login');

            $this->assertGuest();
        }
    }

    public function test_reinstated_user_can_sign_in_again(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $user = User::factory()->suspended()->create([
            'email' => 'restored@example.com',
        ]);

        $this->actingAs($admin)
            ->post("/admin/users/{$user->id}/reinstate")
            ->assertRedirect('/admin/users');

        $this->post('/logout');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user->fresh());
    }
}
