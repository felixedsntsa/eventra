import { Head, Link } from '@inertiajs/react'
import EventLifecycleActions from '../../../components/events/EventLifecycleActions'
import EventStatusBadge from '../../../components/events/EventStatusBadge'
import { buttonClassName } from '../../../components/ui/Button'
import { cardClassName } from '../../../components/ui/Card'
import EmptyState from '../../../components/ui/EmptyState'
import Pagination from '../../../components/ui/Pagination'
import AppLayout from '../../../layouts/AppLayout'
import { pageIntroClassName } from '../../../lib/styles'
import type { OrganizerEventSummary, Paginated } from '../../../types'

type IndexProps = {
    events: Paginated<OrganizerEventSummary>
}

export default function Index({ events }: IndexProps) {
    return (
        <AppLayout title="Your events">
            <Head title="Your events" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className={pageIntroClassName}>
                        Create a draft, fill in the details, then publish when the event is ready for attendees.
                    </p>

                    <Link href="/organizer/events/create" className={buttonClassName()}>
                        New event
                    </Link>
                </div>

                {events.data.length === 0 ? (
                    <EmptyState
                        title="No events yet"
                        description="Start with a draft. You can keep editing it until you are ready to publish."
                        action={
                            <Link href="/organizer/events/create" className={buttonClassName()}>
                                Create your first event
                            </Link>
                        }
                    />
                ) : (
                    <ul className="space-y-4">
                        {events.data.map((event) => (
                            <li key={event.id} className={cardClassName}>
                                <div className="flex flex-wrap items-start justify-between gap-4">
                                    <div className="min-w-0 flex-1 basis-64">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className="text-lg font-semibold tracking-tight break-words">
                                                {event.title}
                                            </h2>
                                            <EventStatusBadge status={event.status} label={event.status_label} />
                                        </div>

                                        <p className="mt-2 text-sm text-muted">
                                            {event.starts_at_display ?? 'Schedule not set'}
                                            {event.starts_at_display && event.timezone
                                                ? ` · ${event.timezone}`
                                                : ''}
                                        </p>

                                        <p className="mt-1 text-sm text-subtle">
                                            {event.venue ?? 'Location not set'}
                                            {event.capacity !== null ? ` · ${event.capacity} seats` : ''}
                                        </p>
                                    </div>

                                    <div className="flex flex-col gap-3 sm:items-end">
                                        <div className="flex flex-wrap items-center gap-2 sm:justify-end">
                                            <Link
                                                href={`/organizer/events/${event.id}/edit`}
                                                className={buttonClassName({
                                                    variant: 'secondary',
                                                    className: 'px-3.5',
                                                })}
                                            >
                                                Edit
                                            </Link>
                                            <Link
                                                href={`/organizer/events/${event.id}/analytics`}
                                                className={buttonClassName({
                                                    variant: 'secondary',
                                                    className: 'px-3.5',
                                                })}
                                            >
                                                Analytics
                                            </Link>
                                            <Link
                                                href={`/organizer/events/${event.id}/participants`}
                                                className={buttonClassName({
                                                    variant: 'secondary',
                                                    className: 'px-3.5',
                                                })}
                                            >
                                                Participants
                                            </Link>
                                            <Link
                                                href={`/organizer/events/${event.id}/check-in`}
                                                className={buttonClassName({
                                                    variant: 'secondary',
                                                    className: 'px-3.5',
                                                })}
                                            >
                                                Check-in
                                            </Link>
                                        </div>

                                        <EventLifecycleActions eventId={event.id} status={event.status} />
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                <Pagination paginator={events} />
            </div>
        </AppLayout>
    )
}
