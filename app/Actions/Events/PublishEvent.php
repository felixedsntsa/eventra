<?php

namespace App\Actions\Events;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PublishEvent
{
    /**
     * Publish a complete draft event.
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

            if ($event->status !== EventStatus::Draft) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft events can be published.',
                ]);
            }

            $errors = $this->publishErrors($event);

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $event->status = EventStatus::Published;
            $event->published_at = now();
            $event->cancelled_at = null;
            $event->save();

            return $event;
        });
    }

    /**
     * @return array<string, string>
     */
    private function publishErrors(Event $event): array
    {
        $errors = [];

        if (blank($event->title)) {
            $errors['title'] = 'A title is required before publishing.';
        }

        if (blank($event->description)) {
            $errors['description'] = 'A description is required before publishing.';
        }

        if ($event->starts_at === null) {
            $errors['starts_at'] = 'A start time is required before publishing.';
        }

        if ($event->ends_at === null) {
            $errors['ends_at'] = 'An end time is required before publishing.';
        }

        if ($event->starts_at !== null && $event->ends_at !== null && $event->ends_at->lte($event->starts_at)) {
            $errors['ends_at'] = 'The end time must be after the start time.';
        }

        if (blank($event->timezone)) {
            $errors['timezone'] = 'A timezone is required before publishing.';
        }

        if ($event->registration_opens_at === null) {
            $errors['registration_opens_at'] = 'A registration open time is required before publishing.';
        }

        if ($event->registration_closes_at === null) {
            $errors['registration_closes_at'] = 'A registration close time is required before publishing.';
        }

        if (
            $event->registration_opens_at !== null
            && $event->registration_closes_at !== null
            && $event->registration_closes_at->lt($event->registration_opens_at)
        ) {
            $errors['registration_closes_at'] = 'Registration must not close before it opens.';
        }

        if ($event->capacity === null || $event->capacity < 1) {
            $errors['capacity'] = 'A positive capacity is required before publishing.';
        }

        if ($event->event_type === EventType::InPerson) {
            if (blank($event->venue_name)) {
                $errors['venue_name'] = 'A venue name is required for in-person events.';
            }

            if (blank($event->venue_address)) {
                $errors['venue_address'] = 'A venue address is required for in-person events.';
            }
        }

        if ($event->event_type === EventType::Online && blank($event->online_url)) {
            $errors['online_url'] = 'A joining URL is required for online events.';
        }

        return $errors;
    }
}
