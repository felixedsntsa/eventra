<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminBootstrapCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_a_verified_platform_admin(): void
    {
        $this->artisan('eventra:create-admin', [
            'email' => 'admin@example.com',
            '--name' => 'Platform Admin',
            '--password' => 'password',
        ])->assertSuccessful();

        $user = User::where('email', 'admin@example.com')->firstOrFail();

        $this->assertTrue($user->isPlatformAdmin());
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_command_promotes_an_existing_user_without_changing_the_password(): void
    {
        $user = User::factory()->create(['email' => 'existing@example.com']);
        $originalPassword = $user->password;

        $this->artisan('eventra:create-admin', [
            'email' => 'Existing@Example.COM',
        ])->assertSuccessful();

        $user->refresh();

        $this->assertTrue($user->isPlatformAdmin());
        $this->assertSame($originalPassword, $user->password);
    }

    public function test_command_verifies_an_existing_unverified_user(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'pending@example.com']);

        $this->artisan('eventra:create-admin', [
            'email' => 'pending@example.com',
        ])->assertSuccessful();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_command_is_idempotent(): void
    {
        $arguments = [
            'email' => 'admin@example.com',
            '--name' => 'Platform Admin',
            '--password' => 'password',
        ];

        $this->artisan('eventra:create-admin', $arguments)->assertSuccessful();
        $this->artisan('eventra:create-admin', $arguments)->assertSuccessful();

        $this->assertSame(1, User::where('email', 'admin@example.com')->count());
        $this->assertTrue(User::where('email', 'admin@example.com')->firstOrFail()->isPlatformAdmin());
    }

    public function test_command_rejects_an_invalid_email(): void
    {
        $this->artisan('eventra:create-admin', [
            'email' => 'not-an-email',
            '--name' => 'Platform Admin',
            '--password' => 'password',
        ])->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'not-an-email']);
    }

    public function test_registration_cannot_grant_platform_admin(): void
    {
        $this->post('/register', [
            'name' => 'Sneaky User',
            'email' => 'sneaky@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'is_platform_admin' => true,
        ]);

        $user = User::where('email', 'sneaky@example.com')->firstOrFail();

        $this->assertFalse($user->isPlatformAdmin());
    }
}
