<?php

namespace App\Actions\Users;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SuspendUser
{
    /**
     * Suspend an account and record the administrative action.
     *
     * @throws ValidationException
     */
    public function handle(User $actor, User $target, string $reason): User
    {
        return DB::transaction(function () use ($actor, $target, $reason): User {
            $target = User::query()
                ->whereKey($target->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($target->is($actor) || $target->isPlatformAdmin()) {
                throw ValidationException::withMessages([
                    'user' => 'Platform administrator accounts cannot be suspended.',
                ]);
            }

            if ($target->isSuspended()) {
                return $target;
            }

            $suspendedAt = now();
            $reason = trim($reason);

            $target->forceFill([
                'suspended_at' => $suspendedAt,
                'suspension_reason' => $reason,
            ])->save();

            ActivityLog::query()->create([
                'actor_id' => $actor->id,
                'action' => 'user.suspended',
                'subject_type' => User::class,
                'subject_id' => $target->id,
                'metadata' => [
                    'reason' => $reason,
                    'suspended_at' => $suspendedAt->toIso8601String(),
                ],
            ]);

            return $target;
        });
    }
}
