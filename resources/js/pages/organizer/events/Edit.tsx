import { Head, Link } from '@inertiajs/react'
import EventForm from '../../../components/events/EventForm'
import EventLifecycleActions from '../../../components/events/EventLifecycleActions'
import EventStatusBadge from '../../../components/events/EventStatusBadge'
import AppLayout from '../../../layouts/AppLayout'
import type { CategoryOption, EventFormData } from '../../../types'

type EditProps = {
    event: EventFormData
    categories: CategoryOption[]
}

export default function Edit({ event, categories }: EditProps) {
    return (
        <AppLayout title="Edit event">
            <Head title={`Edit ${event.title}`} />

            <div className="max-w-3xl">
                <div className="mb-6 space-y-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <EventStatusBadge status={event.status} label={event.status_label} />
                        <Link
                            href="/organizer/events"
                            className="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white"
                        >
                            Back to events
                        </Link>
                        <Link
                            href={`/organizer/events/${event.id}/staff`}
                            className="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400 dark:hover:text-indigo-300"
                        >
                            Manage staff
                        </Link>
                        <Link
                            href={`/organizer/events/${event.id}/check-in`}
                            className="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400 dark:hover:text-indigo-300"
                        >
                            Check-in
                        </Link>
                    </div>

                    <EventLifecycleActions eventId={event.id} status={event.status} />
                </div>

                <EventForm categories={categories} event={event} submitLabel="Save changes" />
            </div>
        </AppLayout>
    )
}
