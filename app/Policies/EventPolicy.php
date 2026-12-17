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
        return $this->canManage($user, $event);
    }

    /**
     * Determine whether the user can view the event's participant list.
     */
    public function viewParticipants(User $user, Event $event): bool
    {
        return $this->canManage($user, $event);
    }

    /**
     * Determine whether the user can view the event's analytics.
     */
    public function viewAnalytics(User $user, Event $event): bool
    {
        return $this->canManage($user, $event);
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

    /**
     * Determine whether the user can publish the event.
     */
    public function publish(User $user, Event $event): bool
    {
        return $this->canManage($user, $event) && $event->status === EventStatus::Draft;
    }

    /**
     * Determine whether the user can cancel the event.
     */
    public function cancel(User $user, Event $event): bool
    {
        return $this->canManage($user, $event)
            && in_array($event->status, [EventStatus::Draft, EventStatus::Published], true);
    }

    /**
     * Determine whether the user can manage the event's staff assignments.
     */
    public function manageStaff(User $user, Event $event): bool
    {
        return $this->canManage($user, $event);
    }

    /**
     * Determine whether the user can run check-in for the event.
     *
     * Platform admins and the owning organizer always qualify. Event staff must
     * hold an explicit assignment for this event.
     */
    public function checkIn(User $user, Event $event): bool
    {
        if ($this->canManage($user, $event)) {
            return true;
        }

        return $user->eventStaffAssignments()
            ->where('event_id', $event->id)
            ->exists();
    }

    private function canManage(User $user, Event $event): bool
    {
        return $user->isPlatformAdmin() || $this->ownsEvent($user, $event);
    }

    private function ownsEvent(User $user, Event $event): bool
    {
        return $event->organizer_profile_id === $user->organizerProfile?->id;
    }
}
