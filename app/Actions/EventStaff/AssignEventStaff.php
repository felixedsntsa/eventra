<?php

namespace App\Actions\EventStaff;

use App\Models\Event;
use App\Models\EventStaff;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AssignEventStaff
{
    /**
     * Assign an existing user as check-in staff for an event.
     *
     * The event's organizer is resolved from the authenticated actor and never
     * from request input. Duplicate assignments are rejected by the database
     * unique constraint and mapped back to a validation error.
     *
     * @throws ValidationException
     */
    public function handle(Event $event, User $actor, string $email): EventStaff
    {
        return DB::transaction(function () use ($event, $actor, $email): EventStaff {
            $staffUser = User::query()
                ->where('email', Str::lower($email))
                ->first();

            if ($staffUser === null) {
                throw ValidationException::withMessages([
                    'email' => 'No account was found with that email address.',
                ]);
            }

            $assignment = new EventStaff;
            $assignment->event()->associate($event);
            $assignment->user()->associate($staffUser);
            $assignment->assignedBy()->associate($actor);

            try {
                $assignment->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'email' => 'That user is already assigned to this event.',
                ]);
            }

            return $assignment;
        });
    }
}
