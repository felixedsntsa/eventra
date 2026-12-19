import { Link } from '@inertiajs/react'
import Badge from '../ui/Badge'
import { cardClassName } from '../ui/Card'
import { cn } from '../../lib/cn'
import { focusRingClassName } from '../../lib/styles'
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
        <article
            className={cn(
                cardClassName,
                'flex h-full flex-col transition-colors hover:border-brand-line',
            )}
        >
            <div className="flex flex-wrap items-center gap-2">
                <Badge tone="primary">{event.category ?? 'Event'}</Badge>
                <Badge tone="neutral">{TYPE_LABELS[event.event_type]}</Badge>
            </div>

            <h2 className="mt-4 text-lg font-semibold tracking-tight break-words text-ink">
                <Link
                    href={`/events/${event.slug}`}
                    className={cn('rounded-sm transition-colors hover:text-brand', focusRingClassName)}
                >
                    {event.title}
                </Link>
            </h2>

            <p className="mt-2 text-sm leading-relaxed text-muted">
                {event.summary ?? 'More details will be announced soon.'}
            </p>

            <dl className="mt-auto space-y-2 pt-5 text-sm">
                <div className="flex items-start gap-3">
                    <dt className="w-16 shrink-0 text-xs font-medium text-subtle">When</dt>
                    <dd className="min-w-0 break-words text-ink-soft">
                        {event.starts_at_display ?? 'Schedule to be announced'}
                        {event.starts_at_display && event.timezone ? ` · ${event.timezone}` : ''}
                    </dd>
                </div>

                <div className="flex items-start gap-3">
                    <dt className="w-16 shrink-0 text-xs font-medium text-subtle">Where</dt>
                    <dd className="min-w-0 break-words text-ink-soft">
                        {event.venue ?? 'Location to be announced'}
                    </dd>
                </div>

                {event.capacity !== null && (
                    <div className="flex items-start gap-3">
                        <dt className="w-16 shrink-0 text-xs font-medium text-subtle">Capacity</dt>
                        <dd className="min-w-0 text-ink-soft tabular-nums">{event.capacity} seats</dd>
                    </div>
                )}
            </dl>

            <Link
                href={`/events/${event.slug}`}
                className={cn(
                    'mt-5 inline-flex min-h-11 items-center text-sm font-semibold text-brand transition-colors hover:text-brand-strong',
                    focusRingClassName,
                )}
            >
                View details
            </Link>
        </article>
    )
}
