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
                    Manage shared categories, review events, and administer user access across the platform.
                </p>

                <div className="grid gap-6 lg:grid-cols-3">
                    <section className={cardClassName}>
                        <h2 className="text-lg font-semibold tracking-tight">Event moderation</h2>
                        <p className="mt-2 text-sm leading-relaxed text-muted">
                            Review platform events and cancel drafts or published listings with a recorded reason.
                        </p>
                        <Link href="/admin/events" className={buttonClassName({ className: 'mt-5' })}>
                            Review events
                        </Link>
                    </section>

                    <section className={cardClassName}>
                        <h2 className="text-lg font-semibold tracking-tight">Category management</h2>
                        <p className="mt-2 text-sm leading-relaxed text-muted">
                            Create, edit, activate, and deactivate categories. Every change is recorded in the
                            activity log with the administrator and time.
                        </p>
                        <Link
                            href="/admin/categories"
                            className={buttonClassName({ variant: 'secondary', className: 'mt-5' })}
                        >
                            Manage categories
                        </Link>
                    </section>

                    <section className={cardClassName}>
                        <h2 className="text-lg font-semibold tracking-tight">User administration</h2>
                        <p className="mt-2 text-sm leading-relaxed text-muted">
                            Review accounts, suspend access with a recorded reason, and reinstate users when
                            appropriate.
                        </p>
                        <Link
                            href="/admin/users"
                            className={buttonClassName({ variant: 'secondary', className: 'mt-5' })}
                        >
                            Review users
                        </Link>
                    </section>
                </div>
            </div>
        </AppLayout>
    )
}
