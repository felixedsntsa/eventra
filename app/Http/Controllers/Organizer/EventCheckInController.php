<?php

namespace App\Http\Controllers\Organizer;

use App\Actions\CheckIn\CheckInTicket;
use App\Enums\EventType;
use App\Enums\TicketVerificationOutcome;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckInTicketRequest;
use App\Models\CheckIn;
use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;
use Inertia\Response;

class EventCheckInController extends Controller
{
    private const INVALID_SCAN_LIMIT = 10;

    private const INVALID_SCAN_DECAY_SECONDS = 60;

    /**
     * Show the check-in console for an event.
     */
    public function index(Request $request, Event $event): Response
    {
        Gate::authorize('checkIn', $event);

        $event->loadCount('checkIns');

        return Inertia::render('organizer/events/CheckIn', [
            'event' => $this->eventSummary($event),
            'checkInResult' => $request->session()->get('check_in_result'),
        ]);
    }

    /**
     * Validate and check in a scanned token or manually entered reference.
     */
    public function store(
        CheckInTicketRequest $request,
        Event $event,
        CheckInTicket $checkInTicket,
    ): RedirectResponse {
        $actor = $request->user();

        abort_if($actor === null, 403);

        $invalidScanKey = "ticket-scan-invalid:{$event->id}:{$actor->getAuthIdentifier()}";

        if (RateLimiter::tooManyAttempts($invalidScanKey, self::INVALID_SCAN_LIMIT)) {
            abort(429, 'Too many invalid ticket scans.', [
                'Retry-After' => (string) RateLimiter::availableIn($invalidScanKey),
            ]);
        }

        $result = $checkInTicket->handle($event, $actor, $request->validated('code'));

        if (in_array($result['outcome'], [TicketVerificationOutcome::Invalid, TicketVerificationOutcome::WrongEvent], true)) {
            RateLimiter::hit($invalidScanKey, self::INVALID_SCAN_DECAY_SECONDS);

            if (RateLimiter::tooManyAttempts($invalidScanKey, self::INVALID_SCAN_LIMIT)) {
                Log::warning('Repeated invalid ticket scans.', [
                    'actor_id' => $actor->getAuthIdentifier(),
                    'event_id' => $event->id,
                    'outcome' => $result['outcome']->value,
                ]);
            }
        }

        return to_route('organizer.events.check-in.index', $event)
            ->with('check_in_result', $this->resultPayload($event, $result));
    }

    /**
     * @return array<string, mixed>
     */
    private function eventSummary(Event $event): array
    {
        $timezone = $event->timezone ?? config('app.timezone');

        return [
            'id' => $event->id,
            'title' => $event->title,
            'status' => $event->status->value,
            'status_label' => $event->status->label(),
            'starts_at_display' => $event->starts_at
                ?->copy()
                ->setTimezone($timezone)
                ->format('D, M j, Y g:i A'),
            'timezone' => $event->timezone,
            'venue' => $event->event_type === EventType::InPerson ? $event->venue_name : 'Online',
            'capacity' => $event->capacity,
            'checked_in_count' => $event->check_ins_count ?? 0,
        ];
    }

    /**
     * Build a minimal, authorization-safe result payload for the UI.
     *
     * Tickets from another event never expose their reference or attendee name.
     *
     * @param  array{outcome: TicketVerificationOutcome, ticket: Ticket|null, check_in: CheckIn|null}  $result
     * @return array<string, mixed>
     */
    private function resultPayload(Event $event, array $result): array
    {
        $outcome = $result['outcome'];
        $ticket = $result['ticket'];
        $checkIn = $result['check_in'];

        if ($outcome === TicketVerificationOutcome::AlreadyCheckedIn && $ticket !== null) {
            $checkIn = $ticket->checkIn()->first();
        }

        $isForeignTicket = $outcome === TicketVerificationOutcome::WrongEvent;

        $ticket?->loadMissing('registration.attendee');

        return [
            'outcome' => $outcome->value,
            'label' => $outcome->label(),
            'reference' => $isForeignTicket ? null : $ticket?->public_reference,
            'attendee_name' => $isForeignTicket ? null : $ticket?->registration?->attendee?->name,
            'method_label' => $isForeignTicket ? null : $checkIn?->method->label(),
            'checked_in_at_display' => $isForeignTicket
                ? null
                : $this->displayDateTime($checkIn?->checked_in_at, $event->timezone),
        ];
    }

    private function displayDateTime(?Carbon $value, ?string $timezone): ?string
    {
        return $value?->copy()
            ->setTimezone($timezone ?? config('app.timezone'))
            ->format('M j, Y g:i A');
    }
}
