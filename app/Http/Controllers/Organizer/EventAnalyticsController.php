<?php

namespace App\Http\Controllers\Organizer;

use App\Enums\EventType;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Ticket;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EventAnalyticsController extends Controller
{
    /**
     * Show persisted registration, capacity, ticket, and check-in metrics for an event.
     */
    public function __invoke(Event $event): Response
    {
        Gate::authorize('viewAnalytics', $event);

        $registrationCounts = Registration::query()
            ->where('event_id', $event->id)
            ->toBase()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $confirmedRegistrations = (int) ($registrationCounts[RegistrationStatus::Confirmed->value] ?? 0);
        $cancelledRegistrations = (int) ($registrationCounts[RegistrationStatus::Cancelled->value] ?? 0);

        $ticketCounts = Ticket::query()
            ->whereIn('registration_id', Registration::query()
                ->where('event_id', $event->id)
                ->select('id'))
            ->toBase()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $checkInTotal = CheckIn::query()->where('event_id', $event->id)->count();
        $timezone = $event->timezone ?? config('app.timezone');

        return Inertia::render('organizer/events/Analytics', [
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'status' => $event->status->value,
                'status_label' => $event->status->label(),
                'starts_at_display' => $this->displayDateTime($event->starts_at, $timezone),
                'timezone' => $event->timezone,
                'venue' => $event->event_type === EventType::InPerson ? $event->venue_name : 'Online',
            ],
            'registrations' => [
                'total' => $confirmedRegistrations + $cancelledRegistrations,
                'confirmed' => $confirmedRegistrations,
                'cancelled' => $cancelledRegistrations,
            ],
            'capacity' => [
                'total' => $event->capacity,
                'used' => $confirmedRegistrations,
                'utilization_percent' => $event->capacity !== null && $event->capacity > 0
                    ? (int) round($confirmedRegistrations / $event->capacity * 100)
                    : null,
            ],
            'tickets' => [
                'total' => $ticketCounts->sum(),
                'valid' => (int) ($ticketCounts[TicketStatus::Valid->value] ?? 0),
                'checked_in' => (int) ($ticketCounts[TicketStatus::CheckedIn->value] ?? 0),
                'revoked' => (int) ($ticketCounts[TicketStatus::Revoked->value] ?? 0),
            ],
            'check_ins' => [
                'total' => $checkInTotal,
                'rate_percent' => $confirmedRegistrations > 0
                    ? (int) round($checkInTotal / $confirmedRegistrations * 100)
                    : null,
            ],
        ]);
    }

    private function displayDateTime(?Carbon $value, string $timezone): ?string
    {
        return $value?->copy()
            ->setTimezone($timezone)
            ->format('M j, Y g:i A');
    }
}
