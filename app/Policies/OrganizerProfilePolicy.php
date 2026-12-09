<?php

namespace App\Policies;

use App\Models\OrganizerProfile;
use App\Models\User;

class OrganizerProfilePolicy
{
    /**
     * Determine whether the user can view the profile.
     */
    public function view(User $user, OrganizerProfile $organizerProfile): bool
    {
        return $this->ownsProfileOrIsAdmin($user, $organizerProfile);
    }

    /**
     * Determine whether the user can create an organizer profile.
     */
    public function create(User $user): bool
    {
        return ! $user->organizerProfile()->exists();
    }

    /**
     * Determine whether the user can update the profile.
     */
    public function update(User $user, OrganizerProfile $organizerProfile): bool
    {
        return $this->ownsProfileOrIsAdmin($user, $organizerProfile);
    }

    private function ownsProfileOrIsAdmin(User $user, OrganizerProfile $organizerProfile): bool
    {
        return $user->isPlatformAdmin() || $organizerProfile->user_id === $user->id;
    }
}
