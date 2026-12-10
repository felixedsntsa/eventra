<?php

namespace Database\Factories;

use App\Enums\TicketStatus;
use App\Models\Registration;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'registration_id' => Registration::factory(),
            'public_reference' => Str::upper(Str::random(12)),
            'qr_token_hash' => hash('sha256', Str::random(40)),
            'status' => TicketStatus::Valid,
            'issued_at' => now(),
            'checked_in_at' => null,
        ];
    }

    /**
     * Indicate that the ticket has been checked in.
     */
    public function checkedIn(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TicketStatus::CheckedIn,
            'checked_in_at' => now(),
        ]);
    }

    /**
     * Indicate that the ticket was revoked.
     */
    public function revoked(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TicketStatus::Revoked,
        ]);
    }
}
