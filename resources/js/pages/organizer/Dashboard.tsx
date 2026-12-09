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
}

export default function Dashboard({ profile, events }: DashboardProps) {
    return (
        <AppLayout title="Organizer">
            <Head title="Organizer dashboard" />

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
                    <h2 className="text-sm font-semibold">Events</h2>
                    <p className="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        You have {events.total} event{events.total === 1 ? '' : 's'}, {events.published} published.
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
        </AppLayout>
    )
}
