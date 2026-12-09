<?php

namespace App\Actions\Events;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelEvent
{
    /**
     * Cancel a draft or published event.
     *
     * @throws ValidationException
     */
    public function handle(Event $event): Event
    {
        return DB::transaction(function () use ($event): Event {
            $event = Event::query()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($event->status, [EventStatus::Draft, EventStatus::Published], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft or published events can be cancelled.',
                ]);
            }

            $event->status = EventStatus::Cancelled;
            $event->cancelled_at = now();
            $event->save();

            return $event;
        });
    }
}
