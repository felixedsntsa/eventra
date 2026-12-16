import { Head, Link } from '@inertiajs/react'
import AppLayout from '../../layouts/AppLayout'

type DashboardProps = {
    profile: {
        id: number
        display_name: string
        description: string | null
    }
    events: {
        total: number
        published: number
    }
    registrations: {
        confirmed: number
    }
    check_ins: {
        total: number
    }
    capacity: {
        total: number
        used: number
        utilization_percent: number | null
    }
}

const statClassName =
    'rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900'

export default function Dashboard({
    profile,
    events,
    registrations,
    check_ins,
    capacity,
}: DashboardProps) {
    return (
        <AppLayout title="Organizer">
            <Head title="Organizer dashboard" />

            <div className="space-y-6">
                <section aria-labelledby="dashboard-metrics-heading">
                    <h2 id="dashboard-metrics-heading" className="text-lg font-semibold">
                        Overview
                    </h2>

                    <dl className="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div className={statClassName}>
                            <dt className="text-sm font-medium text-slate-600 dark:text-slate-400">Events</dt>
                            <dd className="mt-2 text-2xl font-semibold">{events.total}</dd>
                            <dd className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                {events.published} published
                            </dd>
                        </div>

                        <div className={statClassName}>
                            <dt className="text-sm font-medium text-slate-600 dark:text-slate-400">
                                Registrations
                            </dt>
                            <dd className="mt-2 text-2xl font-semibold">{registrations.confirmed}</dd>
                            <dd className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                Confirmed across your events
                            </dd>
                        </div>

                        <div className={statClassName}>
                            <dt className="text-sm font-medium text-slate-600 dark:text-slate-400">
                                Capacity used
                            </dt>
                            <dd className="mt-2 text-2xl font-semibold">
                                {capacity.utilization_percent !== null
                                    ? `${capacity.utilization_percent}%`
                                    : 'Not set'}
                            </dd>
                            <dd className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                {capacity.total > 0
                                    ? `${capacity.used} of ${capacity.total} capacity confirmed`
                                    : 'Add a capacity to your events to measure this'}
                            </dd>
                        </div>

                        <div className={statClassName}>
                            <dt className="text-sm font-medium text-slate-600 dark:text-slate-400">Check-ins</dt>
                            <dd className="mt-2 text-2xl font-semibold">{check_ins.total}</dd>
                            <dd className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                Tickets checked in
                            </dd>
                        </div>
                    </dl>

                    {events.total === 0 && (
                        <p className="mt-4 rounded-xl border border-dashed border-slate-300 p-4 text-sm text-slate-600 dark:border-slate-700 dark:text-slate-400">
                            No events yet. Create your first event to start collecting registrations and check-ins.
                        </p>
                    )}
                </section>

                <div className="grid gap-6 lg:grid-cols-3">
                    <section className="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900 lg:col-span-2">
                        <p className="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-500 dark:text-indigo-400">
                            Organizer profile
                        </p>
                        <h2 className="mt-2 text-xl font-semibold">{profile.display_name}</h2>
                        <p className="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                            {profile.description ?? 'No description yet. Add one so attendees know what to expect.'}
                        </p>

                        <Link
                            href={`/organizer/profile/${profile.id}/edit`}
                            className="mt-6 inline-flex rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                        >
                            Edit profile
                        </Link>
                    </section>

                    <section className="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <h2 className="text-sm font-semibold">Your events</h2>
                        <p className="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                            You have {events.total} event{events.total === 1 ? '' : 's'}, {events.published}{' '}
                            published.
                        </p>

                        <div className="mt-4 flex flex-wrap gap-2">
                            <Link
                                href="/organizer/events"
                                className="inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500"
                            >
                                Manage events
                            </Link>
                            <Link
                                href="/organizer/events/create"
                                className="inline-flex rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                Create event
                            </Link>
                        </div>
                    </section>
                </div>
            </div>
        </AppLayout>
    )
}
