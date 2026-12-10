import { Link } from '@inertiajs/react'
import type { PublicEventSummary } from '../../types'

type PublicEventCardProps = {
    event: PublicEventSummary
}

const TYPE_LABELS = {
    in_person: 'In person',
    online: 'Online',
} as const

export default function PublicEventCard({ event }: PublicEventCardProps) {
    return (
        <article className="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-indigo-300 hover:shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-800">
            <div className="flex flex-wrap items-center gap-2">
                <span className="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200 dark:bg-indigo-950 dark:text-indigo-300 dark:ring-indigo-900">
                    {event.category ?? 'Event'}
                </span>
                <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 ring-1 ring-inset ring-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:ring-slate-700">
                    {TYPE_LABELS[event.event_type]}
                </span>
            </div>

            <h2 className="mt-3 text-lg font-semibold tracking-tight">
                <Link href={`/events/${event.slug}`} className="hover:text-indigo-700 dark:hover:text-indigo-300">
                    {event.title}
                </Link>
            </h2>

            <p className="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                {event.summary ?? 'More details will be announced soon.'}
            </p>

            <dl className="mt-auto space-y-2 pt-5 text-sm">
                <div className="flex items-start gap-2">
                    <dt className="w-16 shrink-0 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                        When
                    </dt>
                    <dd className="text-slate-700 dark:text-slate-300">
                        {event.starts_at_display ?? 'Schedule to be announced'}
                        {event.starts_at_display && event.timezone ? ` · ${event.timezone}` : ''}
                    </dd>
                </div>

                <div className="flex items-start gap-2">
                    <dt className="w-16 shrink-0 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                        Where
                    </dt>
                    <dd className="text-slate-700 dark:text-slate-300">
                        {event.venue ?? 'Location to be announced'}
                    </dd>
                </div>

                {event.capacity !== null && (
                    <div className="flex items-start gap-2">
                        <dt className="w-16 shrink-0 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Capacity
                        </dt>
                        <dd className="text-slate-700 dark:text-slate-300">{event.capacity} seats</dd>
                    </div>
                )}
            </dl>

            <Link
                href={`/events/${event.slug}`}
                className="mt-5 inline-flex text-sm font-semibold text-indigo-700 hover:text-indigo-600 dark:text-indigo-300 dark:hover:text-indigo-200"
            >
                View details →
            </Link>
        </article>
    )
}
