<?php

namespace Tests\Feature;

use App\Models\OrganizerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OrganizerOnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_users_can_view_onboarding(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/organizer/onboarding')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('organizer/Onboarding'));
    }

    public function test_organizer_profile_can_be_created(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/organizer/onboarding', [
                'display_name' => 'Campus Events',
                'description' => 'Student-run meetups.',
            ])
            ->assertRedirect('/organizer');

        $this->assertDatabaseHas('organizer_profiles', [
            'user_id' => $user->id,
            'display_name' => 'Campus Events',
        ]);
    }

    public function test_display_name_is_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/organizer/onboarding', [
                'display_name' => '',
                'description' => 'x',
            ])
            ->assertSessionHasErrors('display_name');

        $this->assertDatabaseCount('organizer_profiles', 0);
    }

    public function test_users_with_a_profile_cannot_create_another(): void
    {
        $user = User::factory()->create();
        OrganizerProfile::factory()->for($user)->create();

        $this->actingAs($user)
            ->get('/organizer/onboarding')
            ->assertRedirect('/organizer');

        $this->actingAs($user)
            ->post('/organizer/onboarding', ['display_name' => 'Second profile'])
            ->assertForbidden();
    }

    public function test_dashboard_redirects_to_onboarding_without_a_profile(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/organizer')
            ->assertRedirect('/organizer/onboarding');
    }

    public function test_dashboard_shows_the_organizer_profile(): void
    {
        $user = User::factory()->create();
        OrganizerProfile::factory()->for($user)->create(['display_name' => 'Northside Events']);

        $this->actingAs($user)
            ->get('/organizer')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/Dashboard')
                ->where('profile.display_name', 'Northside Events')
            );
    }
}
