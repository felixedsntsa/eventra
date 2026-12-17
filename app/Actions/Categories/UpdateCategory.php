<?php

namespace App\Actions\Categories;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateCategory
{
    /**
     * Update a category and record the administrative action with before/after values.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, Category $category, array $data): Category
    {
        return DB::transaction(function () use ($actor, $category, $data): Category {
            $before = [
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'is_active' => $category->is_active,
            ];

            $category->name = $data['name'];

            if (filled($data['slug'] ?? null)) {
                $category->slug = $data['slug'];
            }

            $category->description = $data['description'] ?? null;

            if (array_key_exists('is_active', $data)) {
                $category->is_active = (bool) $data['is_active'];
            }

            $category->save();

            ActivityLog::query()->create([
                'actor_id' => $actor->id,
                'action' => 'category.updated',
                'subject_type' => Category::class,
                'subject_id' => $category->id,
                'metadata' => [
                    'before' => $before,
                    'after' => [
                        'name' => $category->name,
                        'slug' => $category->slug,
                        'description' => $category->description,
                        'is_active' => $category->is_active,
                    ],
                ],
            ]);

            return $category;
        });
    }
}
