<?php

namespace Tests\Feature;

use App\Actions\Tickets\TicketToken;
use App\Models\Event;
use App\Models\EventStaff;
use App\Models\OrganizerProfile;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OrganizerParticipantExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizer_exports_only_their_events_participants_with_safe_csv_fields(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->published()->for($organizer->organizerProfile, 'organizerProfile')->create([
            'title' => 'Campus Hackathon',
            'timezone' => 'Asia/Jakarta',
            'online_url' => 'https://secret.example/join',
        ]);

        $confirmed = $this->participant($event, [
            'name' => 'Alice Attendee',
            'email' => 'alice@example.com',
        ], [
            'registered_at' => Carbon::parse('2026-12-20 03:00:00', 'UTC'),
        ]);
        $ticket = Ticket::factory()->checkedIn()->create([
            'registration_id' => $confirmed->id,
            'checked_in_at' => Carbon::parse('2026-12-20 04:05:00', 'UTC'),
        ]);

        $cancelled = $this->participant($event, [
            'name' => 'Bob Builder',
            'email' => 'bob@example.com',
        ], [
            'registered_at' => Carbon::parse('2026-12-19 01:00:00', 'UTC'),
        ], 'cancelled');
        Ticket::factory()->revoked()->create(['registration_id' => $cancelled->id]);

        $otherEvent = Event::factory()->create();
        $this->participant($otherEvent, [
            'name' => 'Other Event Person',
            'email' => 'other@example.com',
        ]);

        $response = $this->actingAs($organizer)
            ->get("/organizer/events/{$event->id}/participants/export");

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString('campus-hackathon-participants.csv', $disposition);

        $csv = $response->streamedContent();
        $this->assertStringNotContainsString($ticket->qr_token_hash, $csv);
        $this->assertStringNotContainsString(app(TicketToken::class)->render($ticket), $csv);
        $this->assertStringNotContainsString('Other Event Person', $csv);
        $this->assertStringNotContainsString('secret.example', $csv);

        $rows = $this->parseCsv($csv);

        $this->assertSame([
            'Name',
            'Email',
            'Registration status',
            'Registered at (Asia/Jakarta)',
            'Ticket reference',
            'Ticket status',
            'Checked in at (Asia/Jakarta)',
        ], $rows[0]);
        $this->assertCount(3, $rows);
        $this->assertSame([
            'Alice Attendee',
            'alice@example.com',
            'Confirmed',
            'Dec 20, 2026 10:00 AM',
            $ticket->public_reference,
            'Checked in',
            'Dec 20, 2026 11:05 AM',
        ], $rows[1]);
        $this->assertSame('Bob Builder', $rows[2][0]);
        $this->assertSame('bob@example.com', $rows[2][1]);
        $this->assertSame('Cancelled', $rows[2][2]);
        $this->assertSame('Dec 19, 2026 8:00 AM', $rows[2][3]);
        $this->assertSame('Revoked', $rows[2][5]);
        $this->assertSame('', $rows[2][6]);
    }

    public function test_csv_export_respects_the_search_filter_within_the_event(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();
        $otherEvent = Event::factory()->create();

        $this->participant($event, ['name' => 'Alice Attendee', 'email' => 'alice@example.com']);
        $this->participant($event, ['name' => 'Bob Builder', 'email' => 'bob@example.com']);
        $this->participant($otherEvent, ['name' => 'Alice Other Event', 'email' => 'alice.other@example.com']);

        $response = $this->actingAs($organizer)
            ->get("/organizer/events/{$event->id}/participants/export?q=ALICE");

        $response->assertOk();
        $rows = $this->parseCsv($response->streamedContent());

        $this->assertCount(2, $rows);
        $this->assertSame('Alice Attendee', $rows[1][0]);
        $this->assertSame('alice@example.com', $rows[1][1]);

        $emptyResponse = $this->actingAs($organizer)
            ->get("/organizer/events/{$event->id}/participants/export?q=nobody");

        $emptyResponse->assertOk();
        $this->assertCount(1, $this->parseCsv($emptyResponse->streamedContent()));
    }

    public function test_csv_export_neutralizes_spreadsheet_formula_cells(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();

        $this->participant($event, [
            'name' => '=SUM(1,1)',
            'email' => 'formula@example.com',
        ]);

        $response = $this->actingAs($organizer)
            ->get("/organizer/events/{$event->id}/participants/export");

        $response->assertOk();
        $rows = $this->parseCsv($response->streamedContent());

        $this->assertSame("'=SUM(1,1)", $rows[1][0]);
    }

    public function test_other_organizers_staff_and_unassigned_users_cannot_export_csv(): void
    {
        $owner = $this->organizer();
        $event = Event::factory()->for($owner->organizerProfile, 'organizerProfile')->create();
        $this->participant($event, ['name' => 'Private Participant']);

        $this->actingAs($this->organizer())
            ->get("/organizer/events/{$event->id}/participants/export")
            ->assertForbidden()
            ->assertDontSee('Private Participant');

        $staff = User::factory()->create();
        EventStaff::factory()->create([
            'event_id' => $event->id,
            'user_id' => $staff->id,
            'assigned_by' => $owner->id,
        ]);
        $this->actingAs($staff)
            ->get("/organizer/events/{$event->id}/participants/export")
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->get("/organizer/events/{$event->id}/participants/export")
            ->assertForbidden();
    }

    public function test_platform_admin_can_export_any_events_participants(): void
    {
        $event = Event::factory()->create(['title' => 'Admin Exported Event']);
        $this->participant($event, ['name' => 'Platform Visible Participant']);

        $response = $this->actingAs(User::factory()->platformAdmin()->create())
            ->get("/organizer/events/{$event->id}/participants/export");

        $response->assertOk();
        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString('admin-exported-event-participants.csv', $disposition);

        $rows = $this->parseCsv($response->streamedContent());
        $this->assertCount(2, $rows);
        $this->assertSame('Platform Visible Participant', $rows[1][0]);
    }

    public function test_guests_and_unverified_organizers_cannot_export_csv(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();
        $unverified = User::factory()->unverified()->create();
        OrganizerProfile::factory()->for($unverified)->create();

        $this->get("/organizer/events/{$event->id}/participants/export")->assertRedirect('/login');

        $this->actingAs($unverified)
            ->get("/organizer/events/{$event->id}/participants/export")
            ->assertRedirect('/email/verify');
    }

    public function test_export_validates_search_query_and_unknown_events(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer->organizerProfile, 'organizerProfile')->create();

        $this->actingAs($organizer)
            ->from("/organizer/events/{$event->id}/participants")
            ->get("/organizer/events/{$event->id}/participants/export?q=".str_repeat('a', 101))
            ->assertRedirect("/organizer/events/{$event->id}/participants")
            ->assertSessionHasErrors('q');

        $this->actingAs($organizer)
            ->get('/organizer/events/999999/participants/export')
            ->assertNotFound();
    }

    private function organizer(): User
    {
        $user = User::factory()->create();
        OrganizerProfile::factory()->for($user)->create();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attendeeAttributes
     * @param  array<string, mixed>  $registrationAttributes
     */
    private function participant(
        Event $event,
        array $attendeeAttributes = [],
        array $registrationAttributes = [],
        string $status = 'confirmed',
    ): Registration {
        $attendee = User::factory()->create($attendeeAttributes);
        $factory = Registration::factory();

        if ($status === 'cancelled') {
            $factory = $factory->cancelled();
        }

        return $factory->create(array_merge([
            'event_id' => $event->id,
            'attendee_id' => $attendee->id,
        ], $registrationAttributes));
    }

    /**
     * @return array<int, array<int, string|null>>
     */
    private function parseCsv(string $csv): array
    {
        $lines = preg_split('/\r\n|\n|\r/', trim($csv)) ?: [];

        return array_map(
            fn (string $line): array => str_getcsv($line, ',', '"', ''),
            $lines,
        );
    }
}
