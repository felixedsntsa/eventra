<?php

namespace App\Http\Controllers\Attendee;

use App\Actions\Tickets\RenderTicketQrCode;
use App\Enums\EventType;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    /**
     * List the authenticated attendee's tickets.
     */
    public function index(Request $request): Response
    {
        $filter = $request->string('filter')->toString() === 'past' ? 'past' : 'upcoming';
        $attendee = $request->user();

        $tickets = $this->attendeeRegistrations($attendee, $filter)
            ->with([
                'event:id,title,slug,starts_at,ends_at,timezone,event_type,venue_name,status',
                'ticket:id,registration_id,public_reference,status,issued_at',
            ])
            ->orderBy(
                Event::query()->select('starts_at')->whereColumn('events.id', 'registrations.event_id'),
                $filter === 'past' ? 'desc' : 'asc',
            )
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Registration $registration): array => $this->ticketSummary($registration));

        return Inertia::render('tickets/Index', [
            'tickets' => $tickets,
            'filter' => $filter,
            'counts' => [
                'upcoming' => $this->attendeeRegistrations($attendee, 'upcoming')->count(),
                'past' => $this->attendeeRegistrations($attendee, 'past')->count(),
            ],
        ]);
    }

    /**
     * Show one ticket owned by the authenticated attendee.
     */
    public function show(Ticket $ticket, RenderTicketQrCode $renderTicketQrCode): Response
    {
        Gate::authorize('view', $ticket);

        $ticket->load(['registration.attendee:id,name', 'registration.event']);
        $registration = $ticket->registration;
        $event = $registration->event;
        $timezone = $event->timezone ?? config('app.timezone');

        return Inertia::render('tickets/Show', [
            'ticket' => [
                'reference' => $ticket->public_reference,
                'status' => $ticket->status->value,
                'status_label' => $ticket->status->label(),
                'issued_at_display' => $this->displayDateTime($ticket->issued_at, $timezone),
                'checked_in_at_display' => $this->displayDateTime($ticket->checked_in_at, $timezone),
                'qr_data_uri' => $renderTicketQrCode->handle($ticket),
                'attendee_name' => $registration->attendee->name,
                'event' => [
                    'title' => $event->title,
                    'slug' => $event->slug,
                    'status' => $event->status->value,
                    'status_label' => $event->status->label(),
                    'starts_at_display' => $this->displayDateTime($event->starts_at, $timezone),
                    'ends_at_display' => $this->displayDateTime($event->ends_at, $timezone),
                    'timezone' => $event->timezone,
                    'event_type' => $event->event_type->value,
                    'venue_name' => $event->venue_name,
                    'venue_address' => $event->venue_address,
                ],
            ],
        ]);
    }

    /**
     * Query the attendee's registrations that have a ticket, split by event time.
     *
     * @return HasMany<Registration, User>
     */
    private function attendeeRegistrations(User $attendee, string $filter): HasMany
    {
        return $attendee->registrations()
            ->whereHas('ticket')
            ->whereHas('event', fn (Builder $query): Builder => $filter === 'past'
                ? $query->where('ends_at', '<', now())
                : $query->where('ends_at', '>=', now()));
    }

    /**
     * @return array<string, mixed>
     */
    private function ticketSummary(Registration $registration): array
    {
        $ticket = $registration->ticket;
        $event = $registration->event;
        $timezone = $event->timezone ?? config('app.timezone');

        return [
            'reference' => $ticket->public_reference,
            'event_title' => $event->title,
            'event_slug' => $event->slug,
            'event_status' => $event->status->value,
            'event_status_label' => $event->status->label(),
            'starts_at_display' => $this->displayDateTime($event->starts_at, $timezone),
            'timezone' => $event->timezone,
            'venue' => $event->event_type === EventType::InPerson ? $event->venue_name : 'Online',
            'ticket_status' => $ticket->status->value,
            'ticket_status_label' => $ticket->status->label(),
        ];
    }

    private function displayDateTime(?Carbon $value, string $timezone): ?string
    {
        return $value?->copy()->setTimezone($timezone)->format('D, M j, Y g:i A');
    }
}
