<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Default categories available to event organizers.
     *
     * @var array<string, array{name: string, description: string}>
     */
    private const CATEGORIES = [
        'technology' => [
            'name' => 'Technology',
            'description' => 'Software, hardware, and digital product events.',
        ],
        'music' => [
            'name' => 'Music',
            'description' => 'Concerts, festivals, and live performances.',
        ],
        'sports' => [
            'name' => 'Sports',
            'description' => 'Competitions, training sessions, and fitness events.',
        ],
        'arts-culture' => [
            'name' => 'Arts & Culture',
            'description' => 'Exhibitions, theatre, film, and community art.',
        ],
        'business' => [
            'name' => 'Business',
            'description' => 'Networking, conferences, and professional development.',
        ],
        'community' => [
            'name' => 'Community',
            'description' => 'Local gatherings, volunteering, and social causes.',
        ],
        'education' => [
            'name' => 'Education',
            'description' => 'Workshops, classes, and academic events.',
        ],
        'health-wellness' => [
            'name' => 'Health & Wellness',
            'description' => 'Wellbeing, mindfulness, and healthy living.',
        ],
        'food-drink' => [
            'name' => 'Food & Drink',
            'description' => 'Tastings, pop-ups, and culinary experiences.',
        ],
        'other' => [
            'name' => 'Other',
            'description' => 'Events that do not fit another category.',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::CATEGORIES as $slug => $category) {
            Category::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'is_active' => true,
                ],
            );
        }
    }
}
