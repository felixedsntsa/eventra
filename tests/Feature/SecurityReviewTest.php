<?php

namespace Tests\Feature;

use App\Actions\Tickets\TicketToken;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SecurityReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_responses_include_security_headers_and_disable_caching(): void
    {
        $response = $this->get('/login')->assertOk();

        $this->assertSecurityHeaders($response);
    }

    public function test_ticket_page_sets_no_referrer_and_no_store_headers(): void
    {
        $attendee = User::factory()->create();
        $event = Event::factory()->published()->create();
        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'attendee_id' => $attendee->id,
        ]);
        $ticket = Ticket::factory()->create(['registration_id' => $registration->id]);

        $response = $this->actingAs($attendee)
            ->get("/my/tickets/{$ticket->public_reference}")
            ->assertOk();

        $this->assertSecurityHeaders($response);
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertStatus(429);

        $this->assertGuest();
    }

    public function test_account_registration_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/register', [
                'name' => 'Rate Limited',
                'email' => 'not-an-email',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])->assertSessionHasErrors(['email', 'password']);
        }

        $this->post('/register', [
            'name' => 'Rate Limited',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertStatus(429);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_reset_link_requests_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/forgot-password', [
                'email' => 'nobody@example.com',
            ])->assertStatus(302);
        }

        $this->post('/forgot-password', [
            'email' => 'nobody@example.com',
        ])->assertStatus(429);
    }

    public function test_password_reset_submissions_are_rate_limited(): void
    {
        $payload = [
            'token' => 'invalid-token',
            'email' => 'nobody@example.com',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/reset-password', $payload)->assertStatus(302);
        }

        $this->post('/reset-password', $payload)->assertStatus(429);
    }

    public function test_event_registration_is_rate_limited_per_attendee(): void
    {
        $attendee = User::factory()->create();
        $event = $this->openEvent();

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->actingAs($attendee)
                ->post("/events/{$event->slug}/register")
                ->assertStatus(302);
        }

        $this->actingAs($attendee)
            ->post("/events/{$event->slug}/register")
            ->assertStatus(429);

        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_invalid_check_in_scans_are_rate_limited_per_actor_and_event(): void
    {
        Log::spy();

        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->actingAs($organizer)
                ->post("/organizer/events/{$event->id}/check-in", ['code' => 'not-a-real-code'])
                ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'invalid');
        }

        $this->actingAs($organizer)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => 'not-a-real-code'])
            ->assertStatus(429);

        $this->assertDatabaseCount('check_ins', 0);

        Log::shouldHaveReceived('warning')
            ->once()
            ->with('Repeated invalid ticket scans.', [
                'actor_id' => $organizer->id,
                'event_id' => $event->id,
                'outcome' => 'invalid',
            ]);
    }

    public function test_valid_check_in_is_not_blocked_before_invalid_scan_limit(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();
        $registration = Registration::factory()->create(['event_id' => $event->id]);
        $ticket = Ticket::factory()->create(['registration_id' => $registration->id]);
        $token = app(TicketToken::class)->render($ticket);

        $this->actingAs($organizer)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => 'not-a-real-code'])
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'invalid');

        $this->actingAs($organizer)
            ->post("/organizer/events/{$event->id}/check-in", ['code' => $token])
            ->assertSessionHas('check_in_result', fn (array $result): bool => $result['outcome'] === 'valid');

        $this->assertDatabaseCount('check_ins', 1);
    }

    private function assertSecurityHeaders(TestResponse $response): void
    {
        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer');

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
    }

    private function organizer(): User
    {
        $user = User::factory()->create();
        OrganizerProfile::factory()->for($user)->create();

        return $user;
    }

    private function openEvent(): Event
    {
        return Event::factory()->published()->create([
            'starts_at' => now()->addWeek(),
            'ends_at' => now()->addWeek()->addHours(3),
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addDay(),
            'capacity' => 50,
        ]);
    }
}
