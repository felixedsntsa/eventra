<?php

namespace App\Actions\Registrations;

use App\Actions\Tickets\IssueTicket;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\RegistrationConfirmed;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterForEvent
{
    public function __construct(private readonly IssueTicket $issueTicket) {}

    /**
     * Register an attendee for a published event with remaining capacity.
     *
     * The event row is locked so concurrent requests cannot oversell capacity, and
     * the registration and its ticket are created in one transaction.
     *
     * @return array{registration: Registration, ticket: Ticket, token: string}
     *
     * @throws ValidationException
     */
    public function handle(Event $event, User $attendee): array
    {
        $result = DB::transaction(function () use ($event, $attendee): array {
            $event = Event::query()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertRegistrationIsOpen($event);

            if ($event->registrations()->where('attendee_id', $attendee->id)->exists()) {
                throw ValidationException::withMessages([
                    'registration' => 'You are already registered for this event.',
                ]);
            }

            $confirmedRegistrations = $event->registrations()
                ->where('status', RegistrationStatus::Confirmed)
                ->count();

            if ($event->capacity === null) {
                throw ValidationException::withMessages([
                    'registration' => 'Registration is not available for this event.',
                ]);
            }

            if ($confirmedRegistrations >= $event->capacity) {
                throw ValidationException::withMessages([
                    'registration' => 'This event is full.',
                ]);
            }

            $registration = new Registration(['registered_at' => now()]);
            $registration->event()->associate($event);
            $registration->attendee()->associate($attendee);
            $registration->status = RegistrationStatus::Confirmed;

            try {
                $registration->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'registration' => 'You are already registered for this event.',
                ]);
            }

            $issuedTicket = $this->issueTicket->handle($registration);

            return [
                'registration' => $registration,
                'ticket' => $issuedTicket['ticket'],
                'token' => $issuedTicket['token'],
            ];
        });

        $attendee->notify(
            (new RegistrationConfirmed($result['registration'], $result['ticket']))->afterCommit(),
        );

        return $result;
    }

    /**
     * @throws ValidationException
     */
    private function assertRegistrationIsOpen(Event $event): void
    {
        if ($event->status !== EventStatus::Published) {
            throw ValidationException::withMessages([
                'registration' => 'This event is not open for registration.',
            ]);
        }

        if ($event->ends_at !== null && now()->gte($event->ends_at)) {
            throw ValidationException::withMessages([
                'registration' => 'This event has already ended.',
            ]);
        }

        if ($event->registration_opens_at === null || $event->registration_closes_at === null) {
            throw ValidationException::withMessages([
                'registration' => 'Registration is not available for this event.',
            ]);
        }

        if (now()->lt($event->registration_opens_at)) {
            throw ValidationException::withMessages([
                'registration' => 'Registration has not opened yet.',
            ]);
        }

        if (now()->gte($event->registration_closes_at)) {
            throw ValidationException::withMessages([
                'registration' => 'Registration has closed.',
            ]);
        }
    }
}
