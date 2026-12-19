<?php

namespace App\Actions\Users;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReinstateUser
{
    /**
     * Reinstate a suspended account and record the administrative action.
     *
     * @throws ValidationException
     */
    public function handle(User $actor, User $target): User
    {
        return DB::transaction(function () use ($actor, $target): User {
            $target = User::query()
                ->whereKey($target->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($target->is($actor) || $target->isPlatformAdmin()) {
                throw ValidationException::withMessages([
                    'user' => 'Platform administrator accounts cannot be reinstated through moderation.',
                ]);
            }

            if (! $target->isSuspended()) {
                return $target;
            }

            $previousSuspendedAt = $target->suspended_at;
            $previousReason = $target->suspension_reason;
            $reinstatedAt = now();

            $target->forceFill([
                'suspended_at' => null,
                'suspension_reason' => null,
            ])->save();

            ActivityLog::query()->create([
                'actor_id' => $actor->id,
                'action' => 'user.reinstated',
                'subject_type' => User::class,
                'subject_id' => $target->id,
                'metadata' => [
                    'previous_reason' => $previousReason,
                    'previous_suspended_at' => $previousSuspendedAt?->toIso8601String(),
                    'reinstated_at' => $reinstatedAt->toIso8601String(),
                ],
            ]);

            return $target;
        });
    }
}
