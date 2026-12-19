import { Head, Link } from '@inertiajs/react'
import AdminNav from '../../components/admin/AdminNav'
import { buttonClassName } from '../../components/ui/Button'
import { cardClassName } from '../../components/ui/Card'
import AppLayout from '../../layouts/AppLayout'
import { pageIntroClassName } from '../../lib/styles'

export default function Dashboard() {
    return (
        <AppLayout title="Platform administration">
            <Head title="Platform administration" />

            <div className="space-y-6">
                <AdminNav />

                <p className={pageIntroClassName}>
                    Manage the shared categories that organize public event filters and organizer event forms.
                </p>

                <div className="grid gap-6 lg:grid-cols-2">
                    <section className={cardClassName}>
                        <h2 className="text-lg font-semibold tracking-tight">Category management</h2>
                        <p className="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                            Create, edit, activate, and deactivate event categories. Every change is recorded in the
                            activity log with the administrator and time.
                        </p>
                        <Link href="/admin/categories" className={buttonClassName({ className: 'mt-5' })}>
                            Manage categories
                        </Link>
                    </section>

                    <section className={cardClassName}>
                        <h2 className="text-lg font-semibold tracking-tight">Event and user moderation</h2>
                        <p className="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                            Event and user moderation tools are not built yet. This area will expand when those
                            administration milestones are implemented.
                        </p>
                    </section>
                </div>
            </div>
        </AppLayout>
    )
}
