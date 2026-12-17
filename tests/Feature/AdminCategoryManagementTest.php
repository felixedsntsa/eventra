<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminCategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_view_categories_with_event_counts_and_recent_activity(): void
    {
        $admin = User::factory()->platformAdmin()->create(['name' => 'Admin One']);
        $music = Category::factory()->create([
            'name' => 'Music',
            'slug' => 'music',
            'description' => 'Live music',
            'is_active' => true,
        ]);
        Category::factory()->inactive()->create([
            'name' => 'Archived',
            'slug' => 'archived',
        ]);
        Event::factory()->count(2)->create(['category_id' => $music->id]);

        ActivityLog::factory()->create([
            'actor_id' => $admin->id,
            'subject_type' => Category::class,
            'subject_id' => $music->id,
            'action' => 'category.created',
            'metadata' => [
                'name' => 'Music',
                'slug' => 'music',
                'is_active' => true,
            ],
        ]);

        $this->actingAs($admin)
            ->get('/admin/categories')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/categories/Index')
                ->has('categories.data', 2)
                ->where('categories.data.0.name', 'Archived')
                ->where('categories.data.0.is_active', false)
                ->where('categories.data.0.events_count', 0)
                ->where('categories.data.1.name', 'Music')
                ->where('categories.data.1.slug', 'music')
                ->where('categories.data.1.description', 'Live music')
                ->where('categories.data.1.events_count', 2)
                ->where('activity.0.actor_name', 'Admin One')
                ->where('activity.0.action', 'category.created')
                ->where('activity.0.action_label', 'Created')
                ->where('activity.0.subject_label', 'Music')
                ->where('timezone', config('app.timezone'))
            );
    }

    public function test_platform_admin_can_create_a_category_with_generated_slug_and_audit_log(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        Category::factory()->create(['name' => 'Tech Events', 'slug' => 'tech-events']);

        $this->actingAs($admin)
            ->post('/admin/categories', [
                'name' => 'Tech Events',
                'slug' => '',
                'description' => 'Technology meetups',
                'is_active' => true,
            ])
            ->assertRedirect('/admin/categories')
            ->assertSessionHas('success', 'Category created.');

        $category = Category::query()
            ->where('name', 'Tech Events')
            ->where('slug', 'tech-events-2')
            ->sole();

        $this->assertSame('Technology meetups', $category->description);
        $this->assertTrue($category->is_active);

        $log = ActivityLog::query()->sole();
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame('category.created', $log->action);
        $this->assertSame(Category::class, $log->subject_type);
        $this->assertSame($category->id, $log->subject_id);
        $this->assertSame('Tech Events', $log->metadata['name']);
        $this->assertSame('tech-events-2', $log->metadata['slug']);
        $this->assertTrue($log->metadata['is_active']);
    }

    public function test_category_creation_validates_required_fields_and_unique_slug(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        Category::factory()->create(['slug' => 'music']);

        $this->actingAs($admin)
            ->from('/admin/categories/create')
            ->post('/admin/categories', [
                'name' => '',
                'slug' => 'music',
            ])
            ->assertRedirect('/admin/categories/create')
            ->assertSessionHasErrors(['name', 'slug']);

        $this->actingAs($admin)
            ->from('/admin/categories/create')
            ->post('/admin/categories', [
                'name' => 'Valid Name',
                'slug' => 'Invalid Slug',
            ])
            ->assertRedirect('/admin/categories/create')
            ->assertSessionHasErrors('slug');

        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_platform_admin_can_update_a_category_without_detaching_events_and_audits_before_after(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $category = Category::factory()->create([
            'name' => 'Music',
            'slug' => 'music',
            'description' => 'Old description',
            'is_active' => true,
        ]);
        $event = Event::factory()->create(['category_id' => $category->id]);

        $this->actingAs($admin)
            ->put("/admin/categories/{$category->id}", [
                'name' => 'Live Music',
                'slug' => '',
                'description' => 'Updated description',
                'is_active' => false,
            ])
            ->assertRedirect('/admin/categories')
            ->assertSessionHas('success', 'Category updated.');

        $category->refresh();
        $this->assertSame('Live Music', $category->name);
        $this->assertSame('music', $category->slug);
        $this->assertSame('Updated description', $category->description);
        $this->assertFalse($category->is_active);
        $this->assertSame($category->id, $event->fresh()->category_id);

        $log = ActivityLog::query()->sole();
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame('category.updated', $log->action);
        $before = $log->metadata['before'];
        $this->assertSame('Music', $before['name']);
        $this->assertSame('music', $before['slug']);
        $this->assertSame('Old description', $before['description']);
        $this->assertTrue($before['is_active']);

        $after = $log->metadata['after'];
        $this->assertSame('Live Music', $after['name']);
        $this->assertSame('music', $after['slug']);
        $this->assertSame('Updated description', $after['description']);
        $this->assertFalse($after['is_active']);
    }

    public function test_category_update_allows_its_own_slug_and_rejects_another_category_slug(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $music = Category::factory()->create(['slug' => 'music']);
        Category::factory()->create(['slug' => 'sports']);

        $this->actingAs($admin)
            ->put("/admin/categories/{$music->id}", [
                'name' => 'Music',
                'slug' => 'music',
                'description' => null,
                'is_active' => true,
            ])
            ->assertRedirect('/admin/categories');

        $this->actingAs($admin)
            ->from("/admin/categories/{$music->id}/edit")
            ->put("/admin/categories/{$music->id}", [
                'name' => 'Music',
                'slug' => 'sports',
                'description' => null,
                'is_active' => true,
            ])
            ->assertRedirect("/admin/categories/{$music->id}/edit")
            ->assertSessionHasErrors('slug');

        $this->assertSame('music', $music->fresh()->slug);
        $this->assertSame(1, ActivityLog::query()->count());
    }

    public function test_deactivating_a_category_hides_it_from_public_filters_and_organizer_event_forms(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $organizer = User::factory()->create();
        OrganizerProfile::factory()->for($organizer)->create();
        $category = Category::factory()->create(['slug' => 'workshops', 'is_active' => true]);

        $this->actingAs($admin)
            ->put("/admin/categories/{$category->id}", [
                'name' => $category->name,
                'slug' => 'workshops',
                'description' => $category->description,
                'is_active' => false,
            ])
            ->assertRedirect('/admin/categories');

        $this->actingAs($organizer)
            ->get('/events')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('categories', 0));

        $this->actingAs($organizer)
            ->get('/organizer/events/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('categories', 0));
    }

    public function test_only_platform_admins_can_manage_categories(): void
    {
        $category = Category::factory()->create();

        $this->get('/admin/categories')->assertRedirect('/login');

        $unverifiedAdmin = User::factory()->platformAdmin()->unverified()->create();
        $this->actingAs($unverifiedAdmin)
            ->get('/admin/categories')
            ->assertRedirect('/email/verify');

        $regularUser = User::factory()->create();
        $organizer = User::factory()->create();
        OrganizerProfile::factory()->for($organizer)->create();

        foreach ([$regularUser, $organizer] as $user) {
            $this->actingAs($user)->get('/admin/categories')->assertForbidden();
            $this->actingAs($user)->get('/admin/categories/create')->assertForbidden();
            $this->actingAs($user)->post('/admin/categories', [
                'name' => 'Forbidden',
                'is_active' => true,
            ])->assertForbidden();
            $this->actingAs($user)->get("/admin/categories/{$category->id}/edit")->assertForbidden();
            $this->actingAs($user)->put("/admin/categories/{$category->id}", [
                'name' => 'Forbidden',
                'is_active' => true,
            ])->assertForbidden();
        }

        $this->assertSame($category->name, $category->fresh()->name);
        $this->assertSame(1, Category::query()->count());
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_unknown_categories_return_not_found_for_platform_admins(): void
    {
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->get('/admin/categories/999999/edit')
            ->assertNotFound();

        $this->actingAs($admin)
            ->put('/admin/categories/999999', [
                'name' => 'Missing',
                'is_active' => true,
            ])
            ->assertNotFound();
    }
}
