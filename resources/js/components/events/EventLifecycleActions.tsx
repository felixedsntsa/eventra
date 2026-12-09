import { useForm, usePage } from '@inertiajs/react'
import Alert from '../ui/Alert'
import Button from '../ui/Button'
import type { EventStatus, SharedProps } from '../../types'

type PageProps = SharedProps & {
    errors: Record<string, string>
}

type EventLifecycleActionsProps = {
    eventId: number
    status: EventStatus
}

export default function EventLifecycleActions({ eventId, status }: EventLifecycleActionsProps) {
    const { errors } = usePage<PageProps>().props
    const { post, processing } = useForm({})

    const canPublish = status === 'draft'
    const canCancel = status === 'draft' || status === 'published'

    if (!canPublish && !canCancel) {
        return null
    }

    function publish() {
        post(`/organizer/events/${eventId}/publish`, { preserveScroll: true })
    }

    function cancel() {
        if (!window.confirm('Cancel this event? Attendees will no longer be able to register.')) {
            return
        }

        post(`/organizer/events/${eventId}/cancel`, { preserveScroll: true })
    }

    const lifecycleErrors = Object.entries(errors).filter(([field]) =>
        ['status', 'title', 'description', 'starts_at', 'ends_at', 'timezone', 'registration_opens_at', 'registration_closes_at', 'capacity', 'venue_name', 'venue_address', 'online_url'].includes(field),
    )

    return (
        <div className="space-y-3">
            {lifecycleErrors.length > 0 && (
                <Alert tone="error">
                    <p className="font-semibold">This event is not ready to publish yet.</p>
                    <ul className="mt-2 list-disc space-y-1 pl-5">
                        {lifecycleErrors.map(([field, message]) => (
                            <li key={field}>{message}</li>
                        ))}
                    </ul>
                </Alert>
            )}

            <div className="flex flex-wrap items-center gap-2">
                {canPublish && (
                    <Button type="button" disabled={processing} onClick={publish}>
                        {processing ? 'Publishing…' : 'Publish event'}
                    </Button>
                )}

                {canCancel && (
                    <Button
                        type="button"
                        variant="secondary"
                        disabled={processing}
                        onClick={cancel}
                        className="border-red-300 text-red-700 hover:bg-red-50 dark:border-red-900 dark:text-red-300 dark:hover:bg-red-950"
                    >
                        Cancel event
                    </Button>
                )}
            </div>
        </div>
    )
}
