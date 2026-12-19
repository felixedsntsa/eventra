import { Head } from '@inertiajs/react'
import EventContextNav from '../../../components/events/EventContextNav'
import EventForm from '../../../components/events/EventForm'
import EventLifecycleActions from '../../../components/events/EventLifecycleActions'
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

            <div className="max-w-3xl space-y-6">
                <EventContextNav event={event} />

                <EventLifecycleActions eventId={event.id} status={event.status} />

                <EventForm categories={categories} event={event} submitLabel="Save changes" />
            </div>
        </AppLayout>
    )
}
