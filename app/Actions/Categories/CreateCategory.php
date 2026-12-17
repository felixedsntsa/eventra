<?php

namespace App\Actions\Categories;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateCategory
{
    /**
     * Create a category and record the administrative action.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, array $data): Category
    {
        return DB::transaction(function () use ($actor, $data): Category {
            $slug = filled($data['slug'] ?? null)
                ? $data['slug']
                : $this->uniqueSlug($data['name']);

            $category = Category::query()->create([
                'name' => $data['name'],
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            ActivityLog::query()->create([
                'actor_id' => $actor->id,
                'action' => 'category.created',
                'subject_type' => Category::class,
                'subject_id' => $category->id,
                'metadata' => [
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'is_active' => $category->is_active,
                ],
            ]);

            return $category;
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $base = $base !== '' ? $base : 'category';

        $slug = $base;
        $suffix = 2;

        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
