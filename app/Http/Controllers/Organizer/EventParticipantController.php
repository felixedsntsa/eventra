<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchParticipantsRequest;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EventParticipantController extends Controller
{
    /**
     * List and search participants registered for an authorized event.
     */
    public function index(SearchParticipantsRequest $request, Event $event): Response
    {
        Gate::authorize('viewParticipants', $event);

        $search = trim((string) ($request->validated('q') ?? ''));
        $timezone = $event->timezone ?? config('app.timezone');

        $participants = $event->registrations()
            ->with([
                'attendee:id,name,email',
                'ticket:id,registration_id,public_reference,status,checked_in_at',
            ])
            ->when($search !== '', fn (Builder $query): Builder => $this->applySearch($query, $search))
            ->orderByDesc('registered_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Registration $registration): array => $this->participantRow($registration, $timezone));

        return Inertia::render('organizer/events/Participants', [
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'status' => $event->status->value,
                'status_label' => $event->status->label(),
                'timezone' => $event->timezone,
            ],
            'filters' => [
                'q' => $search,
            ],
            'participants' => $participants,
        ]);
    }

    /**
     * Match the search term against attendee names and email addresses.
     */
    private function applySearch(Builder $query, string $search): Builder
    {
        $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

        return $query->whereHas('attendee', function (Builder $query) use ($term): void {
            $query->where(function (Builder $query) use ($term): void {
                $query->whereLike('name', $term, false)
                    ->orWhereLike('email', $term, false);
            });
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function participantRow(Registration $registration, string $timezone): array
    {
        $ticket = $registration->ticket;

        return [
            'id' => $registration->id,
            'name' => $registration->attendee->name,
            'email' => $registration->attendee->email,
            'registration_status' => $registration->status->value,
            'registration_status_label' => $registration->status->label(),
            'registered_at_display' => $this->displayDateTime($registration->registered_at, $timezone),
            'ticket_reference' => $ticket?->public_reference,
            'ticket_status' => $ticket?->status->value,
            'ticket_status_label' => $ticket?->status->label(),
            'checked_in_at_display' => $this->displayDateTime($ticket?->checked_in_at, $timezone),
        ];
    }

    private function displayDateTime(?Carbon $value, string $timezone): ?string
    {
        return $value?->copy()
            ->setTimezone($timezone)
            ->format('M j, Y g:i A');
    }
}
