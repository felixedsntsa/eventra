import { Head, Link, useForm, usePage } from '@inertiajs/react'
import EventStatusBadge from '../../components/events/EventStatusBadge'
import Badge from '../../components/ui/Badge'
import type { BadgeTone } from '../../components/ui/Badge'
import Button, { buttonClassName } from '../../components/ui/Button'
import { cardClassName } from '../../components/ui/Card'
import AppLayout from '../../layouts/AppLayout'
import { textLinkClassName } from '../../lib/styles'
import type { PublicEventDetail, RegistrationStatus, SharedProps } from '../../types'

type ShowProps = {
    event: PublicEventDetail
}

const REGISTRATION_TONES: Record<RegistrationStatus, BadgeTone> = {
    open: 'success',
    not_open: 'info',
    closed: 'neutral',
    cancelled: 'danger',
}

export default function Show({ event }: ShowProps) {
    const { auth, errors } = usePage<SharedProps>().props
    const { post, processing } = useForm({})
    const user = auth.user

    function register() {
        post(`/events/${event.slug}/register`, { preserveScroll: true })
    }

    return (
        <AppLayout title={event.title}>
            <Head title={event.title} />

            <div className="space-y-8">
                <div className="flex flex-wrap items-center gap-2">
                    <EventStatusBadge status={event.status} label={event.status_label} />

                    {event.category && <Badge tone="primary">{event.category.name}</Badge>}

                    <Badge tone="neutral">{event.event_type === 'online' ? 'Online' : 'In person'}</Badge>
                </div>

                {event.summary && (
                    <p className="max-w-3xl text-lg leading-relaxed text-muted">{event.summary}</p>
                )}

                <div className="grid gap-6 lg:grid-cols-3">
                    <section className={`${cardClassName} lg:col-span-2`}>
                        <h2 className="text-lg font-semibold tracking-tight">About this event</h2>
                        <div className="mt-4 text-sm leading-relaxed whitespace-pre-line text-muted">
                            {event.description ?? 'The organizer has not added a description yet.'}
                        </div>
                    </section>

                    <aside className="space-y-4">
                        <section className={cardClassName}>
                            <h2 className="text-sm font-semibold text-ink-soft">When</h2>
                            <p className="mt-2 text-sm font-medium text-ink">
                                {event.starts_at_display ?? 'To be announced'}
                            </p>
                            {event.ends_at_display && (
                                <p className="mt-1 text-sm text-muted">until {event.ends_at_display}</p>
                            )}
                            {event.timezone && <p className="mt-1 text-xs text-subtle">{event.timezone}</p>}
                        </section>

                        <section className={cardClassName}>
                            <h2 className="text-sm font-semibold text-ink-soft">Where</h2>

                            {event.event_type === 'online' ? (
                                <>
                                    <p className="mt-2 text-sm font-medium text-ink">Online event</p>
                                    <p className="mt-1 text-xs leading-relaxed text-subtle">
                                        Joining instructions are shared with registered attendees.
                                    </p>
                                </>
                            ) : (
                                <>
                                    <p className="mt-2 text-sm font-medium text-ink">
                                        {event.venue_name ?? 'Venue to be announced'}
                                    </p>
                                    {event.venue_address && (
                                        <p className="mt-1 text-xs leading-relaxed text-subtle">
                                            {event.venue_address}
                                        </p>
                                    )}
                                </>
                            )}
                        </section>

                        <section className={cardClassName}>
                            <h2 className="text-sm font-semibold text-ink-soft">Registration</h2>

                            <div className="mt-2">
                                <Badge tone={REGISTRATION_TONES[event.registration_status]}>
                                    {event.registration_status_label}
                                </Badge>
                            </div>

                            {event.registration_status === 'open' && event.registration_closes_at_display && (
                                <p className="mt-2 text-xs leading-relaxed text-subtle">
                                    Closes {event.registration_closes_at_display}
                                    {event.timezone ? ` · ${event.timezone}` : ''}
                                </p>
                            )}

                            {event.capacity !== null && (
                                <p className="mt-3 text-sm text-ink-soft tabular-nums">{event.capacity} seats total</p>
                            )}

                            {event.registration_status === 'open' && (
                                <div className="mt-4">
                                    {user === null ? (
                                        <Link
                                            href="/login"
                                            className={buttonClassName({ className: 'w-full' })}
                                        >
                                            Sign in to register
                                        </Link>
                                    ) : !user.email_verified ? (
                                        <Link
                                            href="/email/verify"
                                            className={buttonClassName({ className: 'w-full' })}
                                        >
                                            Verify your email to register
                                        </Link>
                                    ) : (
                                        <Button onClick={register} disabled={processing} className="w-full">
                                            {processing ? 'Registering…' : 'Register for free'}
                                        </Button>
                                    )}

                                    {errors.registration && (
                                        <p role="alert" className="mt-2 text-sm text-danger-ink">
                                            {errors.registration}
                                        </p>
                                    )}
                                </div>
                            )}
                        </section>

                        {event.organizer && (
                            <section className={cardClassName}>
                                <h2 className="text-sm font-semibold text-ink-soft">Organizer</h2>
                                <p className="mt-2 text-sm font-medium text-ink">
                                    {event.organizer.display_name}
                                </p>
                                {event.organizer.description && (
                                    <p className="mt-1 text-xs leading-relaxed text-subtle">
                                        {event.organizer.description}
                                    </p>
                                )}
                            </section>
                        )}
                    </aside>
                </div>

                <Link href="/events" className={textLinkClassName}>
                    Back to events
                </Link>
            </div>
        </AppLayout>
    )
}
