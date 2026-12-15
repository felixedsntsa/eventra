<?php

namespace App\Http\Controllers\Organizer;

use App\Actions\EventStaff\AssignEventStaff;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignEventStaffRequest;
use App\Models\Event;
use App\Models\EventStaff;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EventStaffController extends Controller
{
    /**
     * List the staff members assigned to an event.
     */
    public function index(Event $event): Response
    {
        Gate::authorize('manageStaff', $event);

        $staff = $event->staffAssignments()
            ->with(['user:id,name,email', 'assignedBy:id,name'])
            ->orderBy('created_at')
            ->get();

        return Inertia::render('organizer/events/Staff', [
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'status' => $event->status->value,
                'status_label' => $event->status->label(),
            ],
            'staff' => $this->staffMembers($staff),
        ]);
    }

    /**
     * Assign an existing user as staff for the event.
     */
    public function store(
        AssignEventStaffRequest $request,
        Event $event,
        AssignEventStaff $assignEventStaff,
    ): RedirectResponse {
        $actor = $request->user();

        abort_if($actor === null, 403);

        $assignEventStaff->handle($event, $actor, $request->validated('email'));

        return to_route('organizer.events.staff.index', $event)
            ->with('success', 'Staff member assigned.');
    }

    /**
     * Remove a staff assignment from the event.
     */
    public function destroy(Event $event, EventStaff $eventStaff): RedirectResponse
    {
        Gate::authorize('manageStaff', $event);

        if ($eventStaff->event_id !== $event->id) {
            abort(404);
        }

        $eventStaff->delete();

        return to_route('organizer.events.staff.index', $event)
            ->with('success', 'Staff assignment removed.');
    }

    /**
     * @param  Collection<int, EventStaff>  $staff
     * @return array<int, array<string, mixed>>
     */
    private function staffMembers(Collection $staff): array
    {
        return $staff
            ->map(fn (EventStaff $assignment): array => [
                'id' => $assignment->id,
                'name' => $assignment->user->name,
                'email' => $assignment->user->email,
                'assigned_at_display' => $assignment->created_at?->format('M j, Y g:i A T'),
                'assigned_by_name' => $assignment->assignedBy?->name,
            ])
            ->values()
            ->all();
    }
}
