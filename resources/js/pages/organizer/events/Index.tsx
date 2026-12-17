import { Head, Link } from '@inertiajs/react'
import EventLifecycleActions from '../../../components/events/EventLifecycleActions'
import EventStatusBadge from '../../../components/events/EventStatusBadge'
import AppLayout from '../../../layouts/AppLayout'
import type { OrganizerEventSummary, Paginated } from '../../../types'

type IndexProps = {
    events: Paginated<OrganizerEventSummary>
}

const primaryButtonClassName =
    'inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600'

const secondaryButtonClassName =
    'inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800'

export default function Index({ events }: IndexProps) {
    return (
        <AppLayout title="Your events">
            <Head title="Your events" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className="max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        Create a draft, fill in the details, then publish when the event is ready for attendees.
                    </p>

                    <Link href="/organizer/events/create" className={primaryButtonClassName}>
                        New event
                    </Link>
                </div>

                {events.data.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center dark:border-slate-700 dark:bg-slate-900">
                        <h2 className="text-lg font-semibold">No events yet</h2>
                        <p className="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                            Start with a draft. You can keep editing it until you are ready to publish.
                        </p>
                        <Link href="/organizer/events/create" className={`${primaryButtonClassName} mt-6`}>
                            Create your first event
                        </Link>
                    </div>
                ) : (
                    <ul className="space-y-3">
                        {events.data.map((event) => (
                            <li
                                key={event.id}
                                className="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                            >
                                <div className="flex flex-wrap items-start justify-between gap-4">
                                    <div className="min-w-0">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className="text-lg font-semibold">{event.title}</h2>
                                            <EventStatusBadge status={event.status} label={event.status_label} />
                                        </div>

                                        <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
                                            {event.starts_at_display ?? 'Schedule not set'}
                                            {event.starts_at_display && event.timezone ? ` · ${event.timezone}` : ''}
                                        </p>

                                        <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                                            {event.venue ?? 'Location not set'}
                                            {event.capacity !== null ? ` · ${event.capacity} seats` : ''}
                                        </p>
                                    </div>

                                    <div className="flex flex-col items-end gap-3">
                                        <div className="flex flex-wrap items-center justify-end gap-2">
                                            <Link
                                                href={`/organizer/events/${event.id}/edit`}
                                                className={secondaryButtonClassName}
                                            >
                                                Edit
                                            </Link>
                                            <Link
                                                href={`/organizer/events/${event.id}/analytics`}
                                                className={secondaryButtonClassName}
                                            >
                                                Analytics
                                            </Link>
                                            <Link
                                                href={`/organizer/events/${event.id}/participants`}
                                                className={secondaryButtonClassName}
                                            >
                                                Participants
                                            </Link>
                                            <Link
                                                href={`/organizer/events/${event.id}/check-in`}
                                                className={secondaryButtonClassName}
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

                {events.total > 0 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 text-sm text-slate-600 dark:text-slate-400">
                        <span>
                            Showing {events.from ?? 0}–{events.to ?? 0} of {events.total}
                        </span>

                        <div className="flex items-center gap-2">
                            {events.prev_page_url && (
                                <Link href={events.prev_page_url} preserveScroll className={secondaryButtonClassName}>
                                    Previous
                                </Link>
                            )}
                            {events.next_page_url && (
                                <Link href={events.next_page_url} preserveScroll className={secondaryButtonClassName}>
                                    Next
                                </Link>
                            )}
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    )
}
