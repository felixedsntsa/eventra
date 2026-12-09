<?php

namespace Tests\Feature;

use App\Models\Category;
use Database\Seeders\CategorySeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_factory_creates_an_active_category(): void
    {
        $category = Category::factory()->create();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'is_active' => true,
        ]);
        $this->assertTrue($category->is_active);
    }

    public function test_category_seeder_creates_the_default_categories(): void
    {
        $this->seed(CategorySeeder::class);

        $this->assertDatabaseHas('categories', [
            'slug' => 'technology',
            'name' => 'Technology',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('categories', [
            'slug' => 'other',
        ]);
        $this->assertSame(10, Category::count());
    }

    public function test_category_seeder_is_idempotent(): void
    {
        $this->seed(CategorySeeder::class);
        $category = Category::where('slug', 'music')->firstOrFail();
        $category->update(['name' => 'Renamed Music']);

        $this->seed(CategorySeeder::class);

        $this->assertSame(10, Category::count());
        $this->assertDatabaseHas('categories', [
            'slug' => 'music',
            'name' => 'Renamed Music',
        ]);
    }

    public function test_category_slug_must_be_unique(): void
    {
        Category::factory()->create(['slug' => 'duplicate']);

        $this->expectException(QueryException::class);

        Category::factory()->create(['slug' => 'duplicate']);
    }
}
