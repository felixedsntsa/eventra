import { Head, Link } from '@inertiajs/react'
import EventStatusBadge from '../../../components/events/EventStatusBadge'
import AppLayout from '../../../layouts/AppLayout'
import type { EventAnalytics } from '../../../types'

const secondaryLinkClassName =
    'inline-flex min-h-11 items-center text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'

const cardClassName =
    'rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900'

function MetricCard({
    label,
    value,
    detail,
}: {
    label: string
    value: string | number
    detail: string
}) {
    return (
        <div className={cardClassName}>
            <dt className="text-sm font-medium text-slate-600 dark:text-slate-400">{label}</dt>
            <dd className="mt-2 text-2xl font-semibold tabular-nums">{value}</dd>
            <dd className="mt-1 text-xs text-slate-600 dark:text-slate-400">{detail}</dd>
        </div>
    )
}

function ProgressBar({
    label,
    percent,
    valueText,
}: {
    label: string
    percent: number
    valueText: string
}) {
    const clampedPercent = Math.min(100, Math.max(0, percent))

    return (
        <div>
            <div className="flex flex-wrap items-baseline justify-between gap-2">
                <span className="text-sm font-medium text-slate-600 dark:text-slate-400">{label}</span>
                <span className="text-sm font-semibold tabular-nums">{valueText}</span>
            </div>
            <div
                role="progressbar"
                aria-label={label}
                aria-valuemin={0}
                aria-valuemax={100}
                aria-valuenow={clampedPercent}
                className="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800"
            >
                <div
                    className="h-full rounded-full bg-indigo-600 dark:bg-indigo-500"
                    style={{ width: `${clampedPercent}%` }}
                />
            </div>
        </div>
    )
}

export default function Analytics({
    event,
    registrations,
    capacity,
    tickets,
    check_ins,
}: EventAnalytics) {
    return (
        <AppLayout title="Event analytics">
            <Head title={`Analytics · ${event.title}`} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center gap-2">
                    <EventStatusBadge status={event.status} label={event.status_label} />
                    <span className="text-sm text-slate-600 dark:text-slate-400">{event.title}</span>
                    <Link href={`/organizer/events/${event.id}/participants`} className={secondaryLinkClassName}>
                        Participants
                    </Link>
                    <Link href={`/organizer/events/${event.id}/check-in`} className={secondaryLinkClassName}>
                        Check-in
                    </Link>
                    <Link href={`/organizer/events/${event.id}/edit`} className={secondaryLinkClassName}>
                        Event settings
                    </Link>
                    <Link href="/organizer/events" className={secondaryLinkClassName}>
                        All events
                    </Link>
                </div>

                <p className="max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                    {event.starts_at_display ?? 'Schedule not set'}
                    {event.starts_at_display && event.timezone ? ` · ${event.timezone}` : ''}
                    {event.venue ? ` · ${event.venue}` : ''}
                </p>

                <section aria-labelledby="analytics-kpis-heading">
                    <h2 id="analytics-kpis-heading" className="text-lg font-semibold">
                        Attendance health
                    </h2>

                    <dl className="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <MetricCard
                            label="Confirmed registrations"
                            value={registrations.confirmed}
                            detail={`${registrations.cancelled} cancelled out of ${registrations.total} total`}
                        />
                        <MetricCard
                            label="Capacity used"
                            value={
                                capacity.utilization_percent !== null
                                    ? `${capacity.utilization_percent}%`
                                    : 'Not set'
                            }
                            detail={
                                capacity.total !== null
                                    ? `${capacity.used} of ${capacity.total} seats confirmed`
                                    : 'No capacity limit set for this event'
                            }
                        />
                        <MetricCard
                            label="Check-ins"
                            value={check_ins.total}
                            detail={
                                check_ins.rate_percent !== null
                                    ? `${check_ins.rate_percent}% of confirmed registrations`
                                    : 'No confirmed registrations yet'
                            }
                        />
                        <MetricCard
                            label="Tickets"
                            value={tickets.total}
                            detail={`${tickets.valid} valid · ${tickets.checked_in} checked in · ${tickets.revoked} revoked`}
                        />
                    </dl>
                </section>

                {registrations.total === 0 && (
                    <p className="rounded-2xl border border-dashed border-slate-300 bg-white p-5 text-sm leading-relaxed text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                        No registrations yet. These numbers will update as attendees register and check in. Share
                        the public event page to start collecting registrations.
                    </p>
                )}

                <section aria-labelledby="analytics-progress-heading" className={cardClassName}>
                    <h2 id="analytics-progress-heading" className="text-lg font-semibold">
                        Progress
                    </h2>

                    <div className="mt-5 space-y-5">
                        {capacity.utilization_percent !== null ? (
                            <ProgressBar
                                label="Capacity confirmed"
                                percent={capacity.utilization_percent}
                                valueText={`${capacity.used} of ${capacity.total} seats`}
                            />
                        ) : (
                            <p className="text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                                No capacity limit is set for this event. Add one in event settings to track seat
                                utilization.
                            </p>
                        )}

                        {check_ins.rate_percent !== null ? (
                            <ProgressBar
                                label="Confirmed registrations checked in"
                                percent={check_ins.rate_percent}
                                valueText={`${check_ins.total} of ${registrations.confirmed}`}
                            />
                        ) : (
                            <p className="text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                                Check-in rate will appear once an attendee confirms a registration.
                            </p>
                        )}
                    </div>
                </section>
            </div>
        </AppLayout>
    )
}
