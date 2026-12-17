<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'actor_id' => User::factory(),
            'event_id' => null,
            'action' => 'category.updated',
            'subject_type' => Category::class,
            'subject_id' => null,
            'metadata' => [],
            'created_at' => now(),
        ];
    }
}
