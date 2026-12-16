<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchParticipantsRequest;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        $participants = $this->participantQuery($event, $search)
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
     * Stream the event's participants as a CSV download, respecting the search term.
     */
    public function export(SearchParticipantsRequest $request, Event $event): StreamedResponse
    {
        Gate::authorize('viewParticipants', $event);

        $search = trim((string) ($request->validated('q') ?? ''));
        $timezone = $event->timezone ?? config('app.timezone');
        $filename = (Str::slug($event->title) ?: "event-{$event->id}").'-participants.csv';

        return response()->streamDownload(function () use ($event, $search, $timezone): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                throw new RuntimeException('Unable to open CSV output stream.');
            }

            fputcsv(
                $output,
                [
                    'Name',
                    'Email',
                    'Registration status',
                    "Registered at ({$timezone})",
                    'Ticket reference',
                    'Ticket status',
                    "Checked in at ({$timezone})",
                ],
                ',',
                '"',
                '',
            );

            $this->participantQuery($event, $search)
                ->lazy(500)
                ->each(function (Registration $registration) use ($output, $timezone): void {
                    $row = $this->participantRow($registration, $timezone);

                    fputcsv(
                        $output,
                        [
                            $this->csvCell($row['name']),
                            $this->csvCell($row['email']),
                            $row['registration_status_label'],
                            $row['registered_at_display'] ?? '',
                            $this->csvCell($row['ticket_reference']),
                            $row['ticket_status_label'] ?? '',
                            $row['checked_in_at_display'] ?? '',
                        ],
                        ',',
                        '"',
                        '',
                    );
                });

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Build the event-scoped participant query used by the list and export.
     */
    private function participantQuery(Event $event, string $search): Builder
    {
        return Registration::query()
            ->where('event_id', $event->id)
            ->with([
                'attendee:id,name,email',
                'ticket:id,registration_id,public_reference,status,checked_in_at',
            ])
            ->when($search !== '', fn (Builder $query): Builder => $this->applySearch($query, $search))
            ->orderByDesc('registered_at')
            ->orderByDesc('id');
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

    /**
     * Prevent spreadsheet formula execution in user-controlled CSV cells.
     */
    private function csvCell(?string $value): string
    {
        $cell = $value ?? '';

        return preg_match('/^[=+\-@\t\r]/', $cell) === 1 ? "'".$cell : $cell;
    }
}
