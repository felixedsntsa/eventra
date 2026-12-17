import { Head, Link } from '@inertiajs/react'
import AdminNav from '../../components/admin/AdminNav'
import AppLayout from '../../layouts/AppLayout'

export default function Dashboard() {
    return (
        <AppLayout title="Platform administration">
            <Head title="Platform administration" />

            <div className="space-y-6">
                <AdminNav />

                <section className="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="text-lg font-semibold">Category management</h2>
                    <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        Create, edit, activate, and deactivate event categories. Every change is recorded in the
                        activity log with the administrator and time.
                    </p>
                    <Link
                        href="/admin/categories"
                        className="mt-5 inline-flex min-h-11 items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600"
                    >
                        Manage categories
                    </Link>
                </section>

                <section className="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="text-sm font-semibold">Event and user moderation</h2>
                    <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        Event and user moderation tools are not built yet. This area will expand when those
                        administration milestones are implemented.
                    </p>
                </section>
            </div>
        </AppLayout>
    )
}
