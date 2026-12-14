import { Head, Link, useForm, usePage } from '@inertiajs/react'
import EventStatusBadge from '../../components/events/EventStatusBadge'
import Button from '../../components/ui/Button'
import AppLayout from '../../layouts/AppLayout'
import type { PublicEventDetail, RegistrationStatus, SharedProps } from '../../types'

type ShowProps = {
    event: PublicEventDetail
}

const REGISTRATION_STYLES: Record<RegistrationStatus, string> = {
    open: 'bg-emerald-50 text-emerald-800 ring-emerald-200 dark:bg-emerald-950 dark:text-emerald-300 dark:ring-emerald-900',
    not_open: 'bg-sky-50 text-sky-800 ring-sky-200 dark:bg-sky-950 dark:text-sky-300 dark:ring-sky-900',
    closed: 'bg-slate-100 text-slate-700 ring-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:ring-slate-700',
    cancelled: 'bg-red-50 text-red-800 ring-red-200 dark:bg-red-950 dark:text-red-300 dark:ring-red-900',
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

                    {event.category && (
                        <span className="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200 dark:bg-indigo-950 dark:text-indigo-300 dark:ring-indigo-900">
                            {event.category.name}
                        </span>
                    )}

                    <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 ring-1 ring-inset ring-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:ring-slate-700">
                        {event.event_type === 'online' ? 'Online' : 'In person'}
                    </span>
                </div>

                {event.summary && (
                    <p className="max-w-3xl text-lg leading-relaxed text-slate-600 dark:text-slate-300">
                        {event.summary}
                    </p>
                )}

                <div className="grid gap-6 lg:grid-cols-3">
                    <section className="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900 lg:col-span-2">
                        <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">About this event</h2>
                        <div className="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                            {event.description ?? 'The organizer has not added a description yet.'}
                        </div>
                    </section>

                    <aside className="space-y-4">
                        <section className="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                            <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">When</h2>
                            <p className="mt-2 text-sm text-slate-700 dark:text-slate-300">
                                {event.starts_at_display ?? 'To be announced'}
                            </p>
                            {event.ends_at_display && (
                                <p className="text-sm text-slate-600 dark:text-slate-400">
                                    until {event.ends_at_display}
                                </p>
                            )}
                            {event.timezone && (
                                <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">{event.timezone}</p>
                            )}
                        </section>

                        <section className="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                            <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">Where</h2>

                            {event.event_type === 'online' ? (
                                <>
                                    <p className="mt-2 text-sm text-slate-700 dark:text-slate-300">Online event</p>
                                    <p className="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                        Joining instructions are shared with registered attendees.
                                    </p>
                                </>
                            ) : (
                                <>
                                    <p className="mt-2 text-sm text-slate-700 dark:text-slate-300">
                                        {event.venue_name ?? 'Venue to be announced'}
                                    </p>
                                    {event.venue_address && (
                                        <p className="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                            {event.venue_address}
                                        </p>
                                    )}
                                </>
                            )}
                        </section>

                        <section className="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                            <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">Registration</h2>

                            <p
                                className={`mt-2 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${REGISTRATION_STYLES[event.registration_status]}`}
                            >
                                {event.registration_status_label}
                            </p>

                            {event.registration_status === 'open' && event.registration_closes_at_display && (
                                <p className="mt-2 text-xs text-slate-500 dark:text-slate-400">
                                    Closes {event.registration_closes_at_display}
                                    {event.timezone ? ` · ${event.timezone}` : ''}
                                </p>
                            )}

                            {event.capacity !== null && (
                                <p className="mt-3 text-sm text-slate-700 dark:text-slate-300">
                                    {event.capacity} seats total
                                </p>
                            )}

                            {event.registration_status === 'open' && (
                                <div className="mt-4">
                                    {user === null ? (
                                        <Link
                                            href="/login"
                                            className="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500"
                                        >
                                            Sign in to register
                                        </Link>
                                    ) : !user.email_verified ? (
                                        <Link
                                            href="/email/verify"
                                            className="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500"
                                        >
                                            Verify your email to register
                                        </Link>
                                    ) : (
                                        <Button onClick={register} disabled={processing}>
                                            {processing ? 'Registering…' : 'Register for free'}
                                        </Button>
                                    )}

                                    {errors.registration && (
                                        <p role="alert" className="mt-2 text-sm text-red-600 dark:text-red-400">
                                            {errors.registration}
                                        </p>
                                    )}
                                </div>
                            )}
                        </section>

                        {event.organizer && (
                            <section className="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                                <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                    Organizer
                                </h2>
                                <p className="mt-2 text-sm font-medium text-slate-700 dark:text-slate-300">
                                    {event.organizer.display_name}
                                </p>
                                {event.organizer.description && (
                                    <p className="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                        {event.organizer.description}
                                    </p>
                                )}
                            </section>
                        )}
                    </aside>
                </div>

                <Link
                    href="/events"
                    className="inline-flex text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white"
                >
                    ← Back to events
                </Link>
            </div>
        </AppLayout>
    )
}
