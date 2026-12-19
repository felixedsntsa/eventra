<?php

namespace App\Actions\Events;

use App\Enums\EventStatus;
use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelEvent
{
    /**
     * Cancel a draft or published event.
     *
     * @throws ValidationException
     */
    public function handle(Event $event, ?User $actor = null, ?string $reason = null): Event
    {
        return DB::transaction(function () use ($event, $actor, $reason): Event {
            $event = Event::query()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($event->status, [EventStatus::Draft, EventStatus::Published], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft or published events can be cancelled.',
                ]);
            }

            $previousStatus = $event->status;

            $event->status = EventStatus::Cancelled;
            $event->cancelled_at = now();
            $event->save();

            if ($actor !== null) {
                ActivityLog::query()->create([
                    'actor_id' => $actor->id,
                    'event_id' => $event->id,
                    'action' => 'event.cancelled',
                    'subject_type' => Event::class,
                    'subject_id' => $event->id,
                    'metadata' => array_filter([
                        'reason' => $reason !== null ? trim($reason) : null,
                        'previous_status' => $previousStatus->value,
                        'status' => $event->status->value,
                    ], fn (?string $value): bool => $value !== null),
                ]);
            }

            return $event;
        });
    }
}
