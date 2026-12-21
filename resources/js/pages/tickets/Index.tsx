import { Head, Link } from '@inertiajs/react'
import Badge from '../../components/ui/Badge'
import type { BadgeTone } from '../../components/ui/Badge'
import { buttonClassName } from '../../components/ui/Button'
import { cardClassName } from '../../components/ui/Card'
import EmptyState from '../../components/ui/EmptyState'
import Pagination from '../../components/ui/Pagination'
import AppLayout from '../../layouts/AppLayout'
import { cn } from '../../lib/cn'
import { focusRingClassName, pageIntroClassName } from '../../lib/styles'
import type { AttendeeTicketSummary, Paginated, TicketFilter, TicketStatus } from '../../types'

type IndexProps = {
    tickets: Paginated<AttendeeTicketSummary>
    filter: TicketFilter
    counts: {
        upcoming: number
        past: number
    }
}

const STATUS_TONES: Record<TicketStatus, BadgeTone> = {
    valid: 'success',
    checked_in: 'info',
    revoked: 'danger',
}

const tabClassName = cn(
    'inline-flex min-h-11 items-center rounded-md px-3.5 py-2 text-sm font-medium transition-colors',
    focusRingClassName,
)

function tabStyles(isActive: boolean): string {
    return isActive
        ? `${tabClassName} bg-surface text-ink`
        : `${tabClassName} text-muted hover:text-ink`
}

export default function Index({ tickets, filter, counts }: IndexProps) {
    return (
        <AppLayout title="My tickets">
            <Head title="My tickets" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className={pageIntroClassName}>
                        Show your QR code at the entrance. Every ticket belongs to you alone.
                    </p>

                    <nav
                        aria-label="Ticket timeframe"
                        className="inline-flex flex-wrap items-center gap-1 rounded-lg border border-line bg-panel p-1"
                    >
                        <Link
                            href="/my/tickets"
                            preserveScroll
                            aria-current={filter === 'upcoming' ? 'page' : undefined}
                            className={tabStyles(filter === 'upcoming')}
                        >
                            Upcoming ({counts.upcoming})
                        </Link>
                        <Link
                            href="/my/tickets?filter=past"
                            preserveScroll
                            aria-current={filter === 'past' ? 'page' : undefined}
                            className={tabStyles(filter === 'past')}
                        >
                            Past ({counts.past})
                        </Link>
                    </nav>
                </div>

                {tickets.data.length === 0 ? (
                    <EmptyState
                        title={filter === 'past' ? 'No past tickets' : 'No upcoming tickets'}
                        description={
                            filter === 'past'
                                ? 'Tickets move here after the event ends.'
                                : 'Register for a free event and your ticket will appear here.'
                        }
                        action={
                            filter === 'upcoming' ? (
                                <Link href="/events" className={buttonClassName()}>
                                    Explore events
                                </Link>
                            ) : undefined
                        }
                    />
                ) : (
                    <ul className="space-y-4">
                        {tickets.data.map((ticket) => (
                            <li key={ticket.reference}>
                                <Link
                                    href={`/my/tickets/${ticket.reference}`}
                                    className={cn(
                                        cardClassName,
                                        'block transition-colors hover:border-brand-line',
                                        focusRingClassName,
                                    )}
                                >
                                    <div className="flex flex-wrap items-start justify-between gap-4">
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <h2 className="text-lg font-semibold tracking-tight break-words">
                                                    {ticket.event_title}
                                                </h2>
                                                <Badge tone={STATUS_TONES[ticket.ticket_status]}>
                                                    {ticket.ticket_status_label}
                                                </Badge>
                                                {ticket.event_status === 'cancelled' && (
                                                    <Badge tone="danger">Event cancelled</Badge>
                                                )}
                                            </div>

                                            <p className="mt-2 text-sm text-muted">
                                                {ticket.starts_at_display ?? 'Schedule not set'}
                                                {ticket.starts_at_display && ticket.timezone
                                                    ? ` · ${ticket.timezone}`
                                                    : ''}
                                            </p>

                                            <p className="mt-1 text-sm text-subtle">
                                                {ticket.venue ?? 'Location not set'}
                                            </p>
                                        </div>

                                        <span className="font-mono text-sm font-semibold tracking-wider text-ink-soft whitespace-nowrap">
                                            {ticket.reference}
                                        </span>
                                    </div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                <Pagination paginator={tickets} />
            </div>
        </AppLayout>
    )
}
