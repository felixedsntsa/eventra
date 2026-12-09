<?php

namespace App\Actions\Events;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\OrganizerProfile;
use Illuminate\Support\Str;

class CreateEvent
{
    /**
     * Create a draft event for the given organizer profile.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(OrganizerProfile $organizerProfile, array $attributes): Event
    {
        $slug = $attributes['slug'] ?? null;

        $attributes['slug'] = is_string($slug) && $slug !== ''
            ? $slug
            : $this->uniqueSlug($attributes['title']);

        $event = $organizerProfile->events()->make($attributes);
        $event->status = EventStatus::Draft;
        $event->save();

        return $event;
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $base = $base === '' ? 'event' : $base;
        $slug = $base;
        $suffix = 2;

        while (Event::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
