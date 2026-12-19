import { Head, Link } from '@inertiajs/react'
import { buttonClassName } from '../../components/ui/Button'
import { cardClassName } from '../../components/ui/Card'
import StatCard from '../../components/ui/StatCard'
import AppLayout from '../../layouts/AppLayout'
import { pageIntroClassName } from '../../lib/styles'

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
                <p className={pageIntroClassName}>
                    Track your events, confirmed registrations, capacity use, and check-ins.
                </p>

                <section aria-labelledby="dashboard-metrics-heading">
                    <h2 id="dashboard-metrics-heading" className="text-lg font-semibold tracking-tight">
                        Overview
                    </h2>

                    <dl className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <StatCard
                            label="Events"
                            value={events.total}
                            detail={`${events.published} published`}
                        />

                        <StatCard
                            label="Registrations"
                            value={registrations.confirmed}
                            detail="Confirmed across your events"
                        />

                        <StatCard
                            label="Capacity used"
                            value={
                                capacity.utilization_percent !== null
                                    ? `${capacity.utilization_percent}%`
                                    : 'Not set'
                            }
                            detail={
                                capacity.total > 0
                                    ? `${capacity.used} of ${capacity.total} capacity confirmed`
                                    : 'Add a capacity to your events to measure this'
                            }
                        />

                        <StatCard label="Check-ins" value={check_ins.total} detail="Tickets checked in" />
                    </dl>

                    {events.total === 0 && (
                        <p className="mt-4 rounded-xl border border-dashed border-line-strong bg-surface px-4 py-3 text-sm leading-relaxed text-muted">
                            No events yet. Create your first event to start collecting registrations and check-ins.
                        </p>
                    )}
                </section>

                <div className="grid gap-6 lg:grid-cols-3">
                    <section className={`${cardClassName} lg:col-span-2`}>
                        <p className="text-xs font-medium text-brand">Organizer profile</p>
                        <h2 className="mt-2 text-xl font-semibold tracking-tight break-words">
                            {profile.display_name}
                        </h2>
                        <p className="mt-3 text-sm leading-relaxed text-muted">
                            {profile.description ?? 'No description yet. Add one so attendees know what to expect.'}
                        </p>

                        <Link
                            href={`/organizer/profile/${profile.id}/edit`}
                            className={buttonClassName({ variant: 'secondary', className: 'mt-6' })}
                        >
                            Edit profile
                        </Link>
                    </section>

                    <section className={cardClassName}>
                        <h2 className="text-lg font-semibold tracking-tight">Your events</h2>
                        <p className="mt-2 text-sm leading-relaxed text-muted">
                            You have {events.total} event{events.total === 1 ? '' : 's'}, {events.published}{' '}
                            published.
                        </p>

                        <div className="mt-5 flex flex-wrap gap-2">
                            <Link href="/organizer/events" className={buttonClassName({ className: 'px-3.5' })}>
                                Manage events
                            </Link>
                            <Link
                                href="/organizer/events/create"
                                className={buttonClassName({ variant: 'secondary', className: 'px-3.5' })}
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
