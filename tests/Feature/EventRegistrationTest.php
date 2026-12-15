<?php

namespace Tests\Feature;

use App\Actions\Registrations\RegisterForEvent;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EventRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_register(): void
    {
        $event = $this->openEvent();

        $this->post("/events/{$event->slug}/register")
            ->assertRedirect('/login');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_unverified_users_cannot_register(): void
    {
        $event = $this->openEvent();

        $this->actingAs(User::factory()->unverified()->create())
            ->post("/events/{$event->slug}/register")
            ->assertRedirect('/email/verify');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_a_verified_attendee_can_register_and_receives_a_ticket(): void
    {
        $event = $this->openEvent();
        $attendee = User::factory()->create();

        $this->actingAs($attendee)
            ->post("/events/{$event->slug}/register")
            ->assertRedirect("/events/{$event->slug}")
            ->assertSessionHas('success', 'Registration confirmed.');

        $registration = Registration::where('event_id', $event->id)
            ->where('attendee_id', $attendee->id)
            ->firstOrFail();

        $this->assertSame(RegistrationStatus::Confirmed, $registration->status);
        $this->assertNotNull($registration->registered_at);

        $ticket = $registration->ticket;

        $this->assertNotNull($ticket);
        $this->assertSame(TicketStatus::Valid, $ticket->status);
        $this->assertSame(64, strlen($ticket->qr_token_hash));
    }

    public function test_an_attendee_cannot_register_twice_for_the_same_event(): void
    {
        $event = $this->openEvent();
        $attendee = User::factory()->create();

        $this->actingAs($attendee)->post("/events/{$event->slug}/register");

        $this->actingAs($attendee)
            ->from("/events/{$event->slug}")
            ->post("/events/{$event->slug}/register")
            ->assertRedirect("/events/{$event->slug}")
            ->assertSessionHasErrors('registration');

        $this->assertSame(1, Registration::where('event_id', $event->id)->count());
        $this->assertSame(1, Registration::where('attendee_id', $attendee->id)->count());
        $this->assertDatabaseCount('tickets', 1);
    }

    public function test_a_cancelled_registration_still_blocks_a_second_registration(): void
    {
        $event = $this->openEvent();
        $attendee = User::factory()->create();

        Registration::factory()->cancelled()->create([
            'event_id' => $event->id,
            'attendee_id' => $attendee->id,
        ]);

        $this->actingAs($attendee)
            ->post("/events/{$event->slug}/register")
            ->assertSessionHasErrors('registration');

        $this->assertSame(1, Registration::where('attendee_id', $attendee->id)->count());
    }

    public function test_duplicate_protection_is_scoped_to_a_single_event(): void
    {
        $attendee = User::factory()->create();
        $firstEvent = $this->openEvent();
        $secondEvent = $this->openEvent();

        $this->actingAs($attendee)
            ->post("/events/{$firstEvent->slug}/register")
            ->assertSessionHasNoErrors();

        $this->actingAs($attendee)
            ->post("/events/{$secondEvent->slug}/register")
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Registration::where('attendee_id', $attendee->id)->count());
        $this->assertDatabaseCount('tickets', 2);
    }

    public function test_a_duplicate_takes_precedence_over_a_full_event_message(): void
    {
        $event = $this->openEvent(['capacity' => 1]);
        $attendee = User::factory()->create();
        Registration::factory()->create([
            'event_id' => $event->id,
            'attendee_id' => $attendee->id,
        ]);

        $this->actingAs($attendee)
            ->post("/events/{$event->slug}/register")
            ->assertSessionHasErrors([
                'registration' => 'You are already registered for this event.',
            ]);
    }

    public function test_a_database_unique_violation_is_mapped_to_a_duplicate_error(): void
    {
        $event = $this->openEvent();
        $attendee = User::factory()->create();

        Registration::creating(function (Registration $registration): void {
            DB::table('registrations')->insert([
                'event_id' => $registration->event_id,
                'attendee_id' => $registration->attendee_id,
                'status' => 'confirmed',
                'registered_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        try {
            $this->actingAs($attendee)
                ->post("/events/{$event->slug}/register")
                ->assertSessionHasErrors([
                    'registration' => 'You are already registered for this event.',
                ]);
        } finally {
            Registration::flushEventListeners();
        }

        $this->assertDatabaseCount('registrations', 0);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_only_published_events_accept_registrations(): void
    {
        $attendee = User::factory()->create();

        foreach ([EventStatus::Draft, EventStatus::Cancelled, EventStatus::Completed] as $status) {
            $event = $this->openEvent(['status' => $status]);

            $this->actingAs($attendee)
                ->post("/events/{$event->slug}/register")
                ->assertSessionHasErrors('registration');
        }

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_registration_is_rejected_before_the_window_opens(): void
    {
        $event = $this->openEvent([
            'registration_opens_at' => now()->addDay(),
            'registration_closes_at' => now()->addDays(2),
        ]);

        $this->actingAs(User::factory()->create())
            ->post("/events/{$event->slug}/register")
            ->assertSessionHasErrors('registration');

        $this->assertDatabaseCount('registrations', 0);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_registration_is_rejected_at_the_closing_time(): void
    {
        $event = $this->openEvent();
        $closesAt = $event->registration_closes_at;
        $attendee = User::factory()->create();

        $this->travelTo($closesAt);

        $this->actingAs($attendee)
            ->post("/events/{$event->slug}/register")
            ->assertSessionHasErrors('registration');

        $this->assertDatabaseCount('registrations', 0);
        $this->assertDatabaseCount('tickets', 0);

        $this->travelBack();
    }

    public function test_registration_is_rejected_after_the_event_has_ended(): void
    {
        $event = Event::factory()->published()->create([
            'starts_at' => now()->subHours(3),
            'ends_at' => now()->subHour(),
            'registration_opens_at' => now()->subDays(2),
            'registration_closes_at' => now()->addDay(),
        ]);

        $this->actingAs(User::factory()->create())
            ->post("/events/{$event->slug}/register")
            ->assertSessionHasErrors('registration');

        $this->assertDatabaseCount('registrations', 0);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_registration_is_rejected_without_a_registration_window(): void
    {
        $event = $this->openEvent([
            'registration_opens_at' => null,
            'registration_closes_at' => null,
        ]);

        $this->actingAs(User::factory()->create())
            ->post("/events/{$event->slug}/register")
            ->assertSessionHasErrors('registration');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_registration_is_rejected_when_capacity_is_full(): void
    {
        $event = $this->openEvent(['capacity' => 1]);
        Registration::factory()->create(['event_id' => $event->id]);

        $this->actingAs(User::factory()->create())
            ->post("/events/{$event->slug}/register")
            ->assertSessionHasErrors('registration');

        $this->assertSame(1, Registration::where('event_id', $event->id)->count());
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_cancelled_registrations_do_not_consume_capacity(): void
    {
        $event = $this->openEvent(['capacity' => 1]);
        Registration::factory()->cancelled()->create(['event_id' => $event->id]);

        $this->actingAs(User::factory()->create())
            ->post("/events/{$event->slug}/register")
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame(1, Registration::where('event_id', $event->id)
            ->where('status', RegistrationStatus::Confirmed)
            ->count());
    }

    public function test_registration_opens_exactly_at_the_opening_time(): void
    {
        $opensAt = now()->addHour();
        $event = $this->openEvent([
            'registration_opens_at' => $opensAt,
            'registration_closes_at' => $opensAt->copy()->addDay(),
        ]);
        $attendee = User::factory()->create();

        $this->travelTo($opensAt);

        $this->actingAs($attendee)
            ->post("/events/{$event->slug}/register")
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('registrations', [
            'event_id' => $event->id,
            'attendee_id' => $attendee->id,
            'status' => RegistrationStatus::Confirmed->value,
        ]);
        $this->assertDatabaseCount('tickets', 1);

        $this->travelBack();
    }

    public function test_the_last_available_seat_can_be_claimed_but_no_further_registration_is_accepted(): void
    {
        $event = $this->openEvent(['capacity' => 2]);
        Registration::factory()->create(['event_id' => $event->id]);
        $lastAttendee = User::factory()->create();

        $this->actingAs($lastAttendee)
            ->post("/events/{$event->slug}/register")
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Registration::where('event_id', $event->id)
            ->where('status', RegistrationStatus::Confirmed)
            ->count());
        $this->assertDatabaseCount('tickets', 1);

        $this->actingAs(User::factory()->create())
            ->post("/events/{$event->slug}/register")
            ->assertSessionHasErrors('registration');

        $this->assertSame(2, Registration::where('event_id', $event->id)->count());
        $this->assertDatabaseCount('tickets', 1);
    }

    public function test_a_client_supplied_registration_timestamp_is_ignored(): void
    {
        $event = $this->openEvent();
        $attendee = User::factory()->create();

        $this->actingAs($attendee)
            ->post("/events/{$event->slug}/register", [
                'registered_at' => now()->subYears(5)->toIso8601String(),
            ])
            ->assertSessionHasNoErrors();

        $registration = Registration::where('event_id', $event->id)
            ->where('attendee_id', $attendee->id)
            ->firstOrFail();

        $this->assertTrue($registration->registered_at->gt(now()->subMinute()));
    }

    public function test_a_cancelled_event_that_was_previously_published_rejects_registration(): void
    {
        $event = $this->openEvent([
            'status' => EventStatus::Cancelled,
            'published_at' => now()->subDay(),
            'cancelled_at' => now(),
        ]);

        $this->actingAs(User::factory()->create())
            ->post("/events/{$event->slug}/register")
            ->assertSessionHasErrors('registration');

        $this->assertDatabaseCount('registrations', 0);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_a_client_cannot_register_a_different_attendee(): void
    {
        $event = $this->openEvent();
        $actor = User::factory()->create();
        $victim = User::factory()->create();

        $this->actingAs($actor)
            ->post("/events/{$event->slug}/register", [
                'attendee_id' => $victim->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('registrations', [
            'event_id' => $event->id,
            'attendee_id' => $actor->id,
        ]);
        $this->assertDatabaseMissing('registrations', [
            'event_id' => $event->id,
            'attendee_id' => $victim->id,
        ]);
    }

    public function test_registration_for_an_unknown_event_returns_not_found(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/events/does-not-exist/register')
            ->assertNotFound();

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_registration_is_rejected_when_capacity_is_not_configured(): void
    {
        $event = $this->openEvent(['capacity' => null]);

        $this->actingAs(User::factory()->create())
            ->post("/events/{$event->slug}/register")
            ->assertSessionHasErrors('registration');

        $this->assertDatabaseCount('registrations', 0);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_each_registration_receives_distinct_ticket_credentials(): void
    {
        $event = $this->openEvent();

        $first = app(RegisterForEvent::class)->handle($event, User::factory()->create());
        $second = app(RegisterForEvent::class)->handle($event, User::factory()->create());

        $this->assertNotSame($first['ticket']->public_reference, $second['ticket']->public_reference);
        $this->assertNotSame($first['ticket']->qr_token_hash, $second['ticket']->qr_token_hash);
        $this->assertNotSame($first['token'], $second['token']);
    }

    public function test_the_qr_token_contains_no_attendee_personal_data(): void
    {
        $event = $this->openEvent();
        $attendee = User::factory()->create([
            'name' => 'Ada Lovelace',
            'email' => 'ada.lovelace@example.com',
        ]);

        $result = app(RegisterForEvent::class)->handle($event, $attendee);

        $this->assertStringNotContainsString('Ada Lovelace', $result['token']);
        $this->assertStringNotContainsString('ada.lovelace@example.com', $result['token']);
    }

    public function test_the_issued_ticket_stores_only_a_hash_of_the_raw_token(): void
    {
        $event = $this->openEvent();

        $result = app(RegisterForEvent::class)->handle($event, User::factory()->create());

        $this->assertSame(hash('sha256', $result['token']), $result['ticket']->qr_token_hash);
        $this->assertNotSame($result['token'], $result['ticket']->qr_token_hash);
        $this->assertStringStartsWith('v1.', $result['token']);
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{10}$/', $result['ticket']->public_reference);
        $this->assertArrayNotHasKey('qr_token_hash', $result['ticket']->toArray());
        $this->assertDatabaseMissing('tickets', ['qr_token_hash' => $result['token']]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function openEvent(array $attributes = []): Event
    {
        $startsAt = now()->addWeek();

        return Event::factory()->published()->create(array_merge([
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(3),
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addDays(2),
            'capacity' => 20,
        ], $attributes));
    }
}
