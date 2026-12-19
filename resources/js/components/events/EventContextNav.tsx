import { Link, usePage } from '@inertiajs/react'
import EventStatusBadge from './EventStatusBadge'
import { cn } from '../../lib/cn'
import { focusRingClassName } from '../../lib/styles'
import type { EventStatus } from '../../types'

type EventContextNavProps = {
    event: {
        id: number
        title: string
        status: EventStatus
        status_label: string
    }
    links?: Array<{ href: string; label: string }>
}

function defaultLinks(eventId: number): Array<{ href: string; label: string }> {
    return [
        { href: `/organizer/events/${eventId}/participants`, label: 'Participants' },
        { href: `/organizer/events/${eventId}/check-in`, label: 'Check-in' },
        { href: `/organizer/events/${eventId}/staff`, label: 'Staff' },
        { href: `/organizer/events/${eventId}/edit`, label: 'Event settings' },
        { href: '/organizer/events', label: 'All events' },
    ]
}

export default function EventContextNav({ event, links }: EventContextNavProps) {
    const { url } = usePage()
    const path = url.split('?')[0]
    const items = links ?? defaultLinks(event.id)

    return (
        <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
            <div className="flex min-w-0 flex-wrap items-center gap-2">
                <EventStatusBadge status={event.status} label={event.status_label} />
                <span className="min-w-0 text-sm font-medium break-words text-ink-soft">{event.title}</span>
            </div>

            <nav
                aria-label="Event navigation"
                className="flex flex-wrap items-center gap-1 text-sm font-medium sm:ml-auto"
            >
                {items.map((item) => {
                    const active = path === item.href

                    return (
                        <Link
                            key={item.href}
                            href={item.href}
                            aria-current={active ? 'page' : undefined}
                            className={cn(
                                'inline-flex min-h-11 items-center rounded-lg px-3 py-2 transition-colors',
                                active
                                    ? 'bg-brand-soft text-brand-soft-ink'
                                    : 'text-muted hover:bg-panel hover:text-ink',
                                focusRingClassName,
                            )}
                        >
                            {item.label}
                        </Link>
                    )
                })}
            </nav>
        </div>
    )
}
