<?php

namespace App\Policies;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    /**
     * Determine whether the user can view the event editor or preview.
     */
    public function view(User $user, Event $event): bool
    {
        return $user->isPlatformAdmin() || $this->ownsEvent($user, $event);
    }

    /**
     * Determine whether the user can create events.
     */
    public function create(User $user): bool
    {
        return $user->organizerProfile()->exists();
    }

    /**
     * Determine whether the user can update the event.
     */
    public function update(User $user, Event $event): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $this->ownsEvent($user, $event)
            && in_array($event->status, [EventStatus::Draft, EventStatus::Published], true);
    }

    private function ownsEvent(User $user, Event $event): bool
    {
        return $event->organizer_profile_id === $user->organizerProfile?->id;
    }
}
