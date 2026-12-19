import Badge from '../ui/Badge'
import type { BadgeTone } from '../ui/Badge'
import type { EventStatus } from '../../types'

const TONES: Record<EventStatus, BadgeTone> = {
    draft: 'neutral',
    published: 'success',
    cancelled: 'danger',
    completed: 'primary',
}

type EventStatusBadgeProps = {
    status: EventStatus
    label: string
}

export default function EventStatusBadge({ status, label }: EventStatusBadgeProps) {
    return <Badge tone={TONES[status]}>{label}</Badge>
}
