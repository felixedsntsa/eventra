import { Head } from '@inertiajs/react'
import EventContextNav from '../../../components/events/EventContextNav'
import { cardClassName } from '../../../components/ui/Card'
import StatCard from '../../../components/ui/StatCard'
import AppLayout from '../../../layouts/AppLayout'
import { pageIntroClassName } from '../../../lib/styles'
import type { EventAnalytics } from '../../../types'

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
                <span className="text-sm font-medium text-muted">{label}</span>
                <span className="text-sm font-semibold text-ink tabular-nums">{valueText}</span>
            </div>
            <div
                role="progressbar"
                aria-label={label}
                aria-valuemin={0}
                aria-valuemax={100}
                aria-valuenow={clampedPercent}
                className="mt-2 h-2 w-full overflow-hidden rounded-full bg-panel-strong"
            >
                <div className="h-full rounded-full bg-brand-solid" style={{ width: `${clampedPercent}%` }} />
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
                <EventContextNav event={event} />

                <p className={pageIntroClassName}>
                    {event.starts_at_display ?? 'Schedule not set'}
                    {event.starts_at_display && event.timezone ? ` · ${event.timezone}` : ''}
                    {event.venue ? ` · ${event.venue}` : ''}
                </p>

                <section aria-labelledby="analytics-kpis-heading">
                    <h2 id="analytics-kpis-heading" className="text-lg font-semibold tracking-tight">
                        Attendance health
                    </h2>

                    <dl className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <StatCard
                            label="Confirmed registrations"
                            value={registrations.confirmed}
                            detail={`${registrations.cancelled} cancelled out of ${registrations.total} total`}
                        />
                        <StatCard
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
                        <StatCard
                            label="Check-ins"
                            value={check_ins.total}
                            detail={
                                check_ins.rate_percent !== null
                                    ? `${check_ins.rate_percent}% of confirmed registrations`
                                    : 'No confirmed registrations yet'
                            }
                        />
                        <StatCard
                            label="Tickets"
                            value={tickets.total}
                            detail={`${tickets.valid} valid · ${tickets.checked_in} checked in · ${tickets.revoked} revoked`}
                        />
                    </dl>
                </section>

                {registrations.total === 0 && (
                    <p className="rounded-xl border border-dashed border-line-strong bg-surface p-5 text-sm leading-relaxed text-muted">
                        No registrations yet. These numbers will update as attendees register and check in. Share
                        the public event page to start collecting registrations.
                    </p>
                )}

                <section aria-labelledby="analytics-progress-heading" className={cardClassName}>
                    <h2 id="analytics-progress-heading" className="text-lg font-semibold tracking-tight">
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
                            <p className="text-sm leading-relaxed text-muted">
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
                            <p className="text-sm leading-relaxed text-muted">
                                Check-in rate will appear once an attendee confirms a registration.
                            </p>
                        )}
                    </div>
                </section>
            </div>
        </AppLayout>
    )
}
