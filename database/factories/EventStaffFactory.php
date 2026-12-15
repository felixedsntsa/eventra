<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventStaff;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventStaff>
 */
class EventStaffFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'user_id' => User::factory(),
            'assigned_by' => User::factory(),
        ];
    }
}
