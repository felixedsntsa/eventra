<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Events\CancelEvent;
use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ModerateEventRequest;
use App\Http\Requests\SearchAdminEventsRequest;
use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class EventModerationController extends Controller
{
    /**
     * List events for platform moderation with search, status filtering, and recent activity.
     */
    public function index(SearchAdminEventsRequest $request): Response
    {
        $filters = $request->validated();
        $search = trim((string) ($filters['q'] ?? ''));
        $status = $filters['status'] ?? null;
        $admin = $request->user();

        $events = Event::query()
            ->with([
                'organizerProfile:id,user_id,display_name',
                'organizerProfile.user:id,name,email',
            ])
            ->withCount([
                'registrations as registrations_count',
                'registrations as confirmed_registrations_count' => fn (Builder $query) => $query
                    ->where('status', RegistrationStatus::Confirmed),
            ])
            ->when($search !== '', fn (Builder $query): Builder => $this->applySearch($query, $search))
            ->when($status !== null, fn (Builder $query): Builder => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Event $event): array => $this->eventData($admin, $event));

        $activity = ActivityLog::query()
            ->with(['actor:id,name', 'event:id,title'])
            ->where('subject_type', Event::class)
            ->where('action', 'event.cancelled')
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(fn (ActivityLog $log): array => $this->activityData($log));

        return Inertia::render('admin/events/Index', [
            'events' => $events,
            'filters' => [
                'q' => $search,
                'status' => $status,
            ],
            'activity' => $activity,
            'timezone' => config('app.timezone'),
        ]);
    }

    /**
     * Cancel a draft or published event as a moderation action with an audit trail.
     */
    public function cancel(ModerateEventRequest $request, Event $event, CancelEvent $cancelEvent): RedirectResponse
    {
        $cancelEvent->handle($event, $request->user(), $request->validated('reason'));

        return to_route('admin.events.index')
            ->with('success', 'Event cancelled.');
    }

    private function applySearch(Builder $query, string $search): Builder
    {
        $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

        return $query->where(function (Builder $query) use ($term): void {
            $query->whereLike('title', $term, false)
                ->orWhereLike('slug', $term, false)
                ->orWhereHas('organizerProfile', function (Builder $query) use ($term): void {
                    $query->whereLike('display_name', $term, false)
                        ->orWhereHas('user', function (Builder $query) use ($term): void {
                            $query->whereLike('name', $term, false)
                                ->orWhereLike('email', $term, false);
                        });
                });
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function eventData(User $admin, Event $event): array
    {
        $timezone = $event->timezone ?? config('app.timezone');
        $organizer = $event->organizerProfile;

        return [
            'id' => $event->id,
            'title' => $event->title,
            'slug' => $event->slug,
            'status' => $event->status->value,
            'status_label' => $event->status->label(),
            'event_type' => $event->event_type->value,
            'event_type_label' => $event->event_type->label(),
            'starts_at_display' => $event->starts_at
                ?->copy()
                ->setTimezone($timezone)
                ->format('M j, Y g:i A'),
            'timezone' => $event->timezone,
            'organizer_name' => $organizer?->display_name,
            'organizer_email' => $organizer?->user?->email,
            'registrations_count' => (int) $event->registrations_count,
            'confirmed_registrations_count' => (int) $event->confirmed_registrations_count,
            'can_cancel' => $admin->can('cancel', $event),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function activityData(ActivityLog $log): array
    {
        $metadata = $log->metadata ?? [];

        return [
            'id' => $log->id,
            'actor_name' => $log->actor?->name ?? 'Deleted user',
            'action' => $log->action,
            'action_label' => match ($log->action) {
                'event.cancelled' => 'Cancelled',
                default => $log->action,
            },
            'subject_label' => $log->event?->title ?? 'Event',
            'detail' => $metadata['reason'] ?? null,
            'created_at_display' => $log->created_at?->copy()
                ->setTimezone(config('app.timezone'))
                ->format('M j, Y g:i A'),
        ];
    }
}
