<?php

namespace Tests\Feature;

use App\Actions\Tickets\TicketToken;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\RegistrationConfirmed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationConfirmationNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_registration_queues_confirmation_email_with_safe_ticket_details(): void
    {
        Notification::fake();
        $this->travelTo(Carbon::parse('2026-12-19 12:00:00', 'UTC'));

        $event = $this->openEvent([
            'title' => 'Campus Hackathon',
            'timezone' => 'Asia/Jakarta',
            'starts_at' => Carbon::parse('2026-12-20 03:00:00', 'UTC'),
            'ends_at' => Carbon::parse('2026-12-20 06:00:00', 'UTC'),
            'venue_name' => 'Main Hall',
            'venue_address' => '123 Campus Road',
            'online_url' => 'https://secret.example/join',
        ]);
        $attendee = User::factory()->create(['name' => 'Alice Attendee']);

        $this->actingAs($attendee)
            ->post("/events/{$event->slug}/register")
            ->assertRedirect("/events/{$event->slug}");

        $registration = Registration::where('event_id', $event->id)
            ->where('attendee_id', $attendee->id)
            ->firstOrFail();
        $ticket = $registration->ticket;

        Notification::assertSentTo(
            $attendee,
            RegistrationConfirmed::class,
            function (RegistrationConfirmed $notification) use ($attendee, $registration, $ticket): bool {
                $this->assertTrue($notification->registration->is($registration));
                $this->assertTrue($notification->ticket->is($ticket));

                $mail = $notification->toMail($attendee);
                $body = implode("\n", $mail->introLines);

                $this->assertSame('Registration confirmed: Campus Hackathon', $mail->subject);
                $this->assertSame(route('tickets.show', $ticket->public_reference), $mail->actionUrl);
                $this->assertStringContainsString('Sun, Dec 20, 2026 10:00 AM', $body);
                $this->assertStringContainsString('Sun, Dec 20, 2026 1:00 PM', $body);
                $this->assertStringContainsString('Asia/Jakarta', $body);
                $this->assertStringContainsString('Main Hall, 123 Campus Road', $body);
                $this->assertStringContainsString($ticket->public_reference, $body);
                $this->assertStringNotContainsString(app(TicketToken::class)->render($ticket), $body);
                $this->assertStringNotContainsString($ticket->qr_token_hash, $body);
                $this->assertStringNotContainsString('secret.example', $body);
                $this->assertStringNotContainsString('secret.example', $mail->actionUrl);

                return true;
            },
        );
    }

    public function test_online_event_notification_does_not_expose_the_join_url(): void
    {
        Notification::fake();

        $event = $this->openEvent([
            'title' => 'Online Workshop',
            'event_type' => 'online',
            'venue_name' => null,
            'venue_address' => null,
            'online_url' => 'https://secret.example/join',
        ]);
        $attendee = User::factory()->create();

        $this->actingAs($attendee)
            ->post("/events/{$event->slug}/register")
            ->assertRedirect("/events/{$event->slug}");

        Notification::assertSentTo(
            $attendee,
            RegistrationConfirmed::class,
            function (RegistrationConfirmed $notification) use ($attendee): bool {
                $mail = $notification->toMail($attendee);
                $body = implode("\n", $mail->introLines);

                $this->assertStringContainsString('Online event', $body);
                $this->assertStringNotContainsString('secret.example', $body);
                $this->assertStringNotContainsString('secret.example', $mail->actionUrl);

                return true;
            },
        );
    }

    public function test_rejected_registration_does_not_send_a_confirmation(): void
    {
        Notification::fake();

        $event = $this->openEvent(['capacity' => 1]);
        Registration::factory()->create([
            'event_id' => $event->id,
            'attendee_id' => User::factory()->create()->id,
        ]);
        $attendee = User::factory()->create();

        $this->actingAs($attendee)
            ->from("/events/{$event->slug}")
            ->post("/events/{$event->slug}/register")
            ->assertRedirect("/events/{$event->slug}")
            ->assertSessionHasErrors('registration');

        Notification::assertNothingSentTo($attendee);
        $this->assertDatabaseMissing('registrations', [
            'event_id' => $event->id,
            'attendee_id' => $attendee->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function openEvent(array $attributes = []): Event
    {
        return Event::factory()->published()->create(array_merge([
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addDay(),
        ], $attributes));
    }
}
