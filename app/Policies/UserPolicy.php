<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the actor can suspend the target account.
     */
    public function suspend(User $actor, User $target): bool
    {
        return $this->canModerate($actor, $target);
    }

    /**
     * Determine whether the actor can reinstate the target account.
     */
    public function reinstate(User $actor, User $target): bool
    {
        return $this->canModerate($actor, $target);
    }

    private function canModerate(User $actor, User $target): bool
    {
        return $actor->isPlatformAdmin()
            && ! $actor->is($target)
            && ! $target->isPlatformAdmin();
    }
}
