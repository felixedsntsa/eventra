<?php

namespace Database\Factories;

use App\Enums\CheckInMethod;
use App\Models\CheckIn;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CheckIn>
 */
class CheckInFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'event_id' => Event::factory(),
            'checked_in_by' => User::factory(),
            'checked_in_at' => now(),
            'method' => CheckInMethod::Qr,
        ];
    }

    /**
     * Indicate that the check-in was entered manually.
     */
    public function manual(): static
    {
        return $this->state(fn (array $attributes) => [
            'method' => CheckInMethod::Manual,
        ]);
    }
}
