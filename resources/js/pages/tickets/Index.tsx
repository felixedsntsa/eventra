import { Head, Link } from '@inertiajs/react'
import AppLayout from '../../layouts/AppLayout'
import type { AttendeeTicketSummary, Paginated, TicketFilter, TicketStatus } from '../../types'

type IndexProps = {
    tickets: Paginated<AttendeeTicketSummary>
    filter: TicketFilter
    counts: {
        upcoming: number
        past: number
    }
}

const STATUS_STYLES: Record<TicketStatus, string> = {
    valid: 'bg-emerald-50 text-emerald-800 ring-emerald-200 dark:bg-emerald-950 dark:text-emerald-300 dark:ring-emerald-900',
    checked_in: 'bg-sky-50 text-sky-800 ring-sky-200 dark:bg-sky-950 dark:text-sky-300 dark:ring-sky-900',
    revoked: 'bg-red-50 text-red-800 ring-red-200 dark:bg-red-950 dark:text-red-300 dark:ring-red-900',
}

const secondaryButtonClassName =
    'inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800'

const tabClassName =
    'rounded-lg px-4 py-2 text-sm font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600'

function tabStyles(isActive: boolean): string {
    return isActive
        ? `${tabClassName} bg-indigo-600 text-white hover:bg-indigo-500`
        : `${tabClassName} border border-slate-300 text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800`
}

export default function Index({ tickets, filter, counts }: IndexProps) {
    return (
        <AppLayout title="My tickets">
            <Head title="My tickets" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className="max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        Show your QR code at the entrance. Every ticket belongs to you alone.
                    </p>

                    <div className="flex items-center gap-2" role="tablist" aria-label="Ticket timeframe">
                        <Link
                            href="/my/tickets"
                            preserveScroll
                            role="tab"
                            aria-selected={filter === 'upcoming'}
                            className={tabStyles(filter === 'upcoming')}
                        >
                            Upcoming ({counts.upcoming})
                        </Link>
                        <Link
                            href="/my/tickets?filter=past"
                            preserveScroll
                            role="tab"
                            aria-selected={filter === 'past'}
                            className={tabStyles(filter === 'past')}
                        >
                            Past ({counts.past})
                        </Link>
                    </div>
                </div>

                {tickets.data.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center dark:border-slate-700 dark:bg-slate-900">
                        <h2 className="text-lg font-semibold">
                            {filter === 'past' ? 'No past tickets' : 'No upcoming tickets'}
                        </h2>
                        <p className="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                            {filter === 'past'
                                ? 'Tickets move here after the event ends.'
                                : 'Register for a free event and your ticket will appear here.'}
                        </p>
                        {filter === 'upcoming' && (
                            <Link
                                href="/events"
                                className="mt-6 inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500"
                            >
                                Explore events
                            </Link>
                        )}
                    </div>
                ) : (
                    <ul className="space-y-3">
                        {tickets.data.map((ticket) => (
                            <li key={ticket.reference}>
                                <Link
                                    href={`/my/tickets/${ticket.reference}`}
                                    className="block rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-indigo-300 hover:shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-700"
                                >
                                    <div className="flex flex-wrap items-start justify-between gap-4">
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <h2 className="text-lg font-semibold">{ticket.event_title}</h2>
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${STATUS_STYLES[ticket.ticket_status]}`}
                                                >
                                                    {ticket.ticket_status_label}
                                                </span>
                                            </div>

                                            <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
                                                {ticket.starts_at_display ?? 'Schedule not set'}
                                                {ticket.starts_at_display && ticket.timezone
                                                    ? ` · ${ticket.timezone}`
                                                    : ''}
                                            </p>

                                            <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                                                {ticket.venue ?? 'Location not set'}
                                            </p>
                                        </div>

                                        <span className="font-mono text-sm font-semibold tracking-wider text-slate-700 dark:text-slate-200">
                                            {ticket.reference}
                                        </span>
                                    </div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                {tickets.total > 0 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 text-sm text-slate-600 dark:text-slate-400">
                        <span>
                            Showing {tickets.from ?? 0}–{tickets.to ?? 0} of {tickets.total}
                        </span>

                        <div className="flex items-center gap-2">
                            {tickets.prev_page_url && (
                                <Link href={tickets.prev_page_url} preserveScroll className={secondaryButtonClassName}>
                                    Previous
                                </Link>
                            )}
                            {tickets.next_page_url && (
                                <Link href={tickets.next_page_url} preserveScroll className={secondaryButtonClassName}>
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
