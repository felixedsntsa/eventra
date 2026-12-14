import { Head, Link } from '@inertiajs/react'
import AppLayout from '../../layouts/AppLayout'
import type { AttendeeTicketDetail, TicketStatus } from '../../types'

type ShowProps = {
    ticket: AttendeeTicketDetail
}

const STATUS_STYLES: Record<TicketStatus, string> = {
    valid: 'bg-emerald-50 text-emerald-800 ring-emerald-200 dark:bg-emerald-950 dark:text-emerald-300 dark:ring-emerald-900',
    checked_in: 'bg-sky-50 text-sky-800 ring-sky-200 dark:bg-sky-950 dark:text-sky-300 dark:ring-sky-900',
    revoked: 'bg-red-50 text-red-800 ring-red-200 dark:bg-red-950 dark:text-red-300 dark:ring-red-900',
}

export default function Show({ ticket }: ShowProps) {
    const event = ticket.event

    return (
        <AppLayout title={event.title}>
            <Head title={`Ticket ${ticket.reference}`} />

            <div className="space-y-8">
                <div className="flex flex-wrap items-center gap-2">
                    <span
                        className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${STATUS_STYLES[ticket.status]}`}
                    >
                        {ticket.status_label}
                    </span>

                    <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 ring-1 ring-inset ring-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:ring-slate-700">
                        {event.event_type === 'online' ? 'Online' : 'In person'}
                    </span>
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    <section className="rounded-2xl border border-slate-200 bg-white p-6 text-center dark:border-slate-800 dark:bg-slate-900">
                        <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">Entry QR code</h2>

                        <img
                            src={ticket.qr_data_uri}
                            alt={`QR code for ticket ${ticket.reference}`}
                            width={320}
                            height={320}
                            referrerPolicy="no-referrer"
                            className="mx-auto mt-4 h-64 w-64 rounded-xl border border-slate-200 bg-white p-2 dark:border-slate-700"
                        />

                        <p className="mt-4 font-mono text-lg font-semibold tracking-widest text-slate-900 dark:text-slate-100">
                            {ticket.reference}
                        </p>

                        <p className="mt-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                            Present this code at the entrance. A screenshot works, but do not share it with anyone.
                        </p>

                        {ticket.checked_in_at_display && (
                            <p className="mt-4 text-sm font-medium text-sky-700 dark:text-sky-300">
                                Checked in {ticket.checked_in_at_display}
                            </p>
                        )}
                    </section>

                    <section className="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900 lg:col-span-2">
                        <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">Event</h2>

                        <p className="mt-2 text-lg font-semibold text-slate-900 dark:text-slate-100">{event.title}</p>

                        <dl className="mt-4 space-y-3 text-sm">
                            <div>
                                <dt className="font-medium text-slate-500 dark:text-slate-400">When</dt>
                                <dd className="mt-0.5 text-slate-700 dark:text-slate-300">
                                    {event.starts_at_display ?? 'To be announced'}
                                    {event.ends_at_display ? ` – ${event.ends_at_display}` : ''}
                                </dd>
                                {event.timezone && (
                                    <dd className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{event.timezone}</dd>
                                )}
                            </div>

                            <div>
                                <dt className="font-medium text-slate-500 dark:text-slate-400">Where</dt>
                                <dd className="mt-0.5 text-slate-700 dark:text-slate-300">
                                    {event.event_type === 'online'
                                        ? 'Online — joining instructions are shared by the organizer'
                                        : event.venue_name ?? 'Venue to be announced'}
                                </dd>
                                {event.event_type === 'in_person' && event.venue_address && (
                                    <dd className="mt-0.5 whitespace-pre-line text-xs text-slate-500 dark:text-slate-400">
                                        {event.venue_address}
                                    </dd>
                                )}
                            </div>

                            <div>
                                <dt className="font-medium text-slate-500 dark:text-slate-400">Attendee</dt>
                                <dd className="mt-0.5 text-slate-700 dark:text-slate-300">{ticket.attendee_name}</dd>
                            </div>

                            <div>
                                <dt className="font-medium text-slate-500 dark:text-slate-400">Issued</dt>
                                <dd className="mt-0.5 text-slate-700 dark:text-slate-300">
                                    {ticket.issued_at_display ?? 'Unknown'}
                                </dd>
                            </div>
                        </dl>

                        <Link
                            href={`/events/${event.slug}`}
                            className="mt-6 inline-flex text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400"
                        >
                            View event details
                        </Link>
                    </section>
                </div>

                <Link
                    href="/my/tickets"
                    className="inline-flex text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white"
                >
                    ← Back to my tickets
                </Link>
            </div>
        </AppLayout>
    )
}
