<?php

namespace Database\Factories;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Category;
use App\Models\Event;
use App\Models\OrganizerProfile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = Str::title(fake()->unique()->words(3, true));
        $startsAt = fake()->dateTimeBetween('+1 week', '+2 months');
        $endsAt = (clone $startsAt)->modify('+3 hours');

        return [
            'organizer_profile_id' => OrganizerProfile::factory(),
            'category_id' => Category::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'summary' => fake()->sentence(12),
            'description' => fake()->paragraphs(3, true),
            'cover_image_path' => null,
            'event_type' => EventType::InPerson,
            'venue_name' => fake()->company(),
            'venue_address' => fake()->address(),
            'online_url' => null,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'timezone' => 'UTC',
            'registration_opens_at' => (clone $startsAt)->modify('-2 weeks'),
            'registration_closes_at' => (clone $startsAt)->modify('-1 hour'),
            'capacity' => fake()->numberBetween(10, 500),
            'status' => EventStatus::Draft,
            'published_at' => null,
            'cancelled_at' => null,
        ];
    }

    /**
     * Indicate that the event is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EventStatus::Published,
            'published_at' => now(),
        ]);
    }

    /**
     * Indicate that the event is online.
     */
    public function online(): static
    {
        return $this->state(fn (array $attributes) => [
            'event_type' => EventType::Online,
            'venue_name' => null,
            'venue_address' => null,
            'online_url' => fake()->url(),
        ]);
    }
}
