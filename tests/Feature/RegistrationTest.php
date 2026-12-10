<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_factory_creates_a_confirmed_registration(): void
    {
        $registration = Registration::factory()->create();

        $this->assertSame(RegistrationStatus::Confirmed, $registration->status);
        $this->assertInstanceOf(Event::class, $registration->event);
        $this->assertInstanceOf(User::class, $registration->attendee);
        $this->assertNotNull($registration->registered_at);
        $this->assertNull($registration->cancelled_at);
    }

    public function test_cancelled_state_sets_status_and_timestamp(): void
    {
        $registration = Registration::factory()->cancelled()->create();

        $this->assertSame(RegistrationStatus::Cancelled, $registration->status);
        $this->assertNotNull($registration->cancelled_at);
    }

    public function test_ownership_and_lifecycle_fields_are_not_mass_assignable(): void
    {
        $registration = new Registration;

        $this->assertTrue($registration->isFillable('registered_at'));
        $this->assertFalse($registration->isFillable('event_id'));
        $this->assertFalse($registration->isFillable('attendee_id'));
        $this->assertFalse($registration->isFillable('status'));
        $this->assertFalse($registration->isFillable('cancelled_at'));
    }

    public function test_an_attendee_can_register_for_an_event_only_once(): void
    {
        $registration = Registration::factory()->create();

        $this->expectException(QueryException::class);

        Registration::factory()->create([
            'event_id' => $registration->event_id,
            'attendee_id' => $registration->attendee_id,
        ]);
    }

    public function test_an_attendee_can_register_for_different_events(): void
    {
        $registration = Registration::factory()->create();

        $second = Registration::factory()->create([
            'attendee_id' => $registration->attendee_id,
        ]);

        $this->assertNotSame($registration->event_id, $second->event_id);
        $this->assertSame(2, $registration->attendee->registrations()->count());
    }

    public function test_status_check_constraint_rejects_unknown_values(): void
    {
        $registration = Registration::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('registrations')
            ->where('id', $registration->id)
            ->update(['status' => 'waitlisted']);
    }

    public function test_deleting_an_event_deletes_its_registrations(): void
    {
        $registration = Registration::factory()->create();

        $registration->event->delete();

        $this->assertDatabaseMissing('registrations', ['id' => $registration->id]);
    }

    public function test_deleting_an_attendee_deletes_their_registrations(): void
    {
        $registration = Registration::factory()->create();

        $registration->attendee->delete();

        $this->assertDatabaseMissing('registrations', ['id' => $registration->id]);
    }
}
