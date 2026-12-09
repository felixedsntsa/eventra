<?php

namespace App\Actions\Events;

use App\Models\Event;

class UpdateEvent
{
    /**
     * Update an event's editable attributes.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(Event $event, array $attributes): Event
    {
        if (array_key_exists('slug', $attributes) && $attributes['slug'] === null) {
            unset($attributes['slug']);
        }

        $event->update($attributes);

        return $event;
    }
}
