<?php

namespace App\Notifications;

use App\Enums\EventType;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Carbon;

#[Tries(3)]
#[Backoff([60, 300])]
class RegistrationConfirmed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Registration $registration,
        public Ticket $ticket,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $event = $this->registration->event;
        $timezone = $event->timezone ?? config('app.timezone');

        return (new MailMessage)
            ->subject('Registration confirmed: '.$event->title)
            ->greeting('Hi '.$this->registration->attendee->name.',')
            ->line('Your registration for '.$event->title.' is confirmed.')
            ->line('When: '.$this->displayDateTime($event->starts_at, $timezone).' to '.$this->displayDateTime($event->ends_at, $timezone).' ('.$timezone.')')
            ->line('Where: '.$this->location($event))
            ->line('Ticket reference: '.$this->ticket->public_reference)
            ->action('View ticket', route('tickets.show', $this->ticket->public_reference))
            ->line('Your ticket wallet is the reliable source if this email does not arrive.')
            ->salutation(config('app.name'));
    }

    private function displayDateTime(?Carbon $value, string $timezone): string
    {
        return $value?->copy()->setTimezone($timezone)->format('D, M j, Y g:i A') ?? 'schedule unavailable';
    }

    private function location(Event $event): string
    {
        if ($event->event_type !== EventType::InPerson) {
            return 'Online event';
        }

        $location = implode(', ', array_filter([$event->venue_name, $event->venue_address]));

        return $location !== '' ? $location : 'See event page';
    }
}
