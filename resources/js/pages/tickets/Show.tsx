import { Head, Link } from '@inertiajs/react'
import Badge from '../../components/ui/Badge'
import type { BadgeTone } from '../../components/ui/Badge'
import { cardClassName } from '../../components/ui/Card'
import AppLayout from '../../layouts/AppLayout'
import { cn } from '../../lib/cn'
import { focusRingClassName, textLinkClassName } from '../../lib/styles'
import type { AttendeeTicketDetail, TicketStatus } from '../../types'

type ShowProps = {
    ticket: AttendeeTicketDetail
}

const STATUS_TONES: Record<TicketStatus, BadgeTone> = {
    valid: 'success',
    checked_in: 'info',
    revoked: 'danger',
}

export default function Show({ ticket }: ShowProps) {
    const event = ticket.event

    return (
        <AppLayout title={event.title}>
            <Head title={`Ticket ${ticket.reference}`} />

            <div className="space-y-8">
                <div className="flex flex-wrap items-center gap-2">
                    <Badge tone={STATUS_TONES[ticket.status]}>{ticket.status_label}</Badge>
                    {event.status === 'cancelled' && <Badge tone="danger">Event cancelled</Badge>}
                    <Badge tone="neutral">{event.event_type === 'online' ? 'Online' : 'In person'}</Badge>
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    <section className={`${cardClassName} text-center`}>
                        <h2 className="text-lg font-semibold tracking-tight">Entry QR code</h2>

                        <img
                            src={ticket.qr_data_uri}
                            alt={`QR code for ticket ${ticket.reference}`}
                            width={320}
                            height={320}
                            referrerPolicy="no-referrer"
                            className="mx-auto mt-4 h-64 w-64 rounded-xl border border-line bg-white p-2"
                        />

                        <p className="mt-4 font-mono text-lg font-semibold tracking-widest text-ink">
                            {ticket.reference}
                        </p>

                        <p className="mt-2 text-xs leading-relaxed text-subtle">
                            Present this code at the entrance. A screenshot works, but do not share it with anyone.
                        </p>

                        {ticket.checked_in_at_display && (
                            <p className="mt-4 text-sm font-medium text-info-ink">
                                Checked in {ticket.checked_in_at_display}
                            </p>
                        )}
                    </section>

                    <section className={`${cardClassName} lg:col-span-2`}>
                        <h2 className="text-lg font-semibold tracking-tight">Event</h2>

                        <p className="mt-3 text-xl font-semibold tracking-tight break-words">{event.title}</p>

                        <dl className="mt-5 space-y-4 text-sm">
                            <div>
                                <dt className="font-medium text-subtle">When</dt>
                                <dd className="mt-0.5 text-ink-soft">
                                    {event.starts_at_display ?? 'To be announced'}
                                    {event.ends_at_display ? ` to ${event.ends_at_display}` : ''}
                                </dd>
                                {event.timezone && <dd className="mt-0.5 text-xs text-subtle">{event.timezone}</dd>}
                            </div>

                            <div>
                                <dt className="font-medium text-subtle">Where</dt>
                                <dd className="mt-0.5 text-ink-soft">
                                    {event.event_type === 'online'
                                        ? 'Online: joining instructions are shared by the organizer'
                                        : (event.venue_name ?? 'Venue to be announced')}
                                </dd>
                                {event.event_type === 'in_person' && event.venue_address && (
                                    <dd className="mt-0.5 text-xs leading-relaxed whitespace-pre-line text-subtle">
                                        {event.venue_address}
                                    </dd>
                                )}
                            </div>

                            <div>
                                <dt className="font-medium text-subtle">Attendee</dt>
                                <dd className="mt-0.5 break-words text-ink-soft">{ticket.attendee_name}</dd>
                            </div>

                            <div>
                                <dt className="font-medium text-subtle">Issued</dt>
                                <dd className="mt-0.5 text-ink-soft">{ticket.issued_at_display ?? 'Unknown'}</dd>
                            </div>
                        </dl>

                        <Link
                            href={`/events/${event.slug}`}
                            className={cn(
                                'mt-6 inline-flex min-h-11 items-center text-sm font-semibold text-brand transition-colors hover:text-brand-strong',
                                focusRingClassName,
                            )}
                        >
                            View event details
                        </Link>
                    </section>
                </div>

                <Link href="/my/tickets" className={textLinkClassName}>
                    Back to my tickets
                </Link>
            </div>
        </AppLayout>
    )
}
