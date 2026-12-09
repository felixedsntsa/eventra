import { cn } from '../../lib/cn'
import type { EventStatus } from '../../types'

const STYLES: Record<EventStatus, string> = {
    draft:
        'bg-slate-100 text-slate-700 ring-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:ring-slate-700',
    published:
        'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-950 dark:text-emerald-300 dark:ring-emerald-900',
    cancelled:
        'bg-red-50 text-red-700 ring-red-200 dark:bg-red-950 dark:text-red-300 dark:ring-red-900',
    completed:
        'bg-indigo-50 text-indigo-700 ring-indigo-200 dark:bg-indigo-950 dark:text-indigo-300 dark:ring-indigo-900',
}

type EventStatusBadgeProps = {
    status: EventStatus
    label: string
}

export default function EventStatusBadge({ status, label }: EventStatusBadgeProps) {
    return (
        <span
            className={cn(
                'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset',
                STYLES[status],
            )}
        >
            {label}
        </span>
    )
}
