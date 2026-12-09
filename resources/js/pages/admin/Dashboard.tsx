import { Head } from '@inertiajs/react'
import AppLayout from '../../layouts/AppLayout'

export default function Dashboard() {
    return (
        <AppLayout title="Platform administration">
            <Head title="Platform administration" />

            <section className="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h2 className="text-lg font-semibold">Administrator access confirmed</h2>
                <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                    Category, event, and user moderation tools arrive in the administration milestone. This page is
                    protected by the platform administrator capability.
                </p>
            </section>
        </AppLayout>
    )
}
