import { Head } from '@inertiajs/react'
import EventForm from '../../../components/events/EventForm'
import AppLayout from '../../../layouts/AppLayout'
import { pageIntroClassName } from '../../../lib/styles'
import type { CategoryOption } from '../../../types'

type CreateProps = {
    categories: CategoryOption[]
}

export default function Create({ categories }: CreateProps) {
    return (
        <AppLayout title="Create event">
            <Head title="Create event" />

            <div className="max-w-3xl">
                <p className={`${pageIntroClassName} mb-6`}>
                    Save the essentials now and finish the schedule, registration, and location details later. The
                    event stays private until you publish it.
                </p>

                <EventForm categories={categories} submitLabel="Create draft" />
            </div>
        </AppLayout>
    )
}
