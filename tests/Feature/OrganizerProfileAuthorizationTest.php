<?php

namespace Tests\Feature;

use App\Models\OrganizerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OrganizerProfileAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_the_profile_editor(): void
    {
        $user = User::factory()->create();
        $profile = OrganizerProfile::factory()->for($user)->create();

        $this->actingAs($user)
            ->get("/organizer/profile/{$profile->id}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizer/Profile')
                ->where('profile.id', $profile->id)
            );
    }

    public function test_owner_can_update_the_profile(): void
    {
        $user = User::factory()->create();
        $profile = OrganizerProfile::factory()->for($user)->create(['display_name' => 'Old Name']);

        $this->actingAs($user)
            ->put("/organizer/profile/{$profile->id}", [
                'display_name' => 'New Name',
                'description' => 'Updated description.',
            ])
            ->assertRedirect("/organizer/profile/{$profile->id}/edit");

        $this->assertDatabaseHas('organizer_profiles', [
            'id' => $profile->id,
            'display_name' => 'New Name',
        ]);
    }

    public function test_another_organizer_cannot_view_the_profile(): void
    {
        $profile = OrganizerProfile::factory()->create();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)
            ->get("/organizer/profile/{$profile->id}/edit")
            ->assertForbidden();
    }

    public function test_another_organizer_cannot_update_the_profile(): void
    {
        $profile = OrganizerProfile::factory()->create(['display_name' => 'Original Name']);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)
            ->put("/organizer/profile/{$profile->id}", [
                'display_name' => 'Hijacked',
                'description' => null,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('organizer_profiles', [
            'id' => $profile->id,
            'display_name' => 'Original Name',
        ]);
    }

    public function test_platform_admin_can_view_and_update_any_profile(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $profile = OrganizerProfile::factory()->create(['display_name' => 'Original Name']);

        $this->actingAs($admin)
            ->get("/organizer/profile/{$profile->id}/edit")
            ->assertOk();

        $this->actingAs($admin)
            ->put("/organizer/profile/{$profile->id}", [
                'display_name' => 'Moderated Name',
                'description' => null,
            ])
            ->assertRedirect("/organizer/profile/{$profile->id}/edit");

        $this->assertDatabaseHas('organizer_profiles', [
            'id' => $profile->id,
            'display_name' => 'Moderated Name',
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $profile = OrganizerProfile::factory()->create();

        $this->get("/organizer/profile/{$profile->id}/edit")
            ->assertRedirect('/login');
    }
}
