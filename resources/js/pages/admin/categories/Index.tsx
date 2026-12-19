import { Head, Link } from '@inertiajs/react'
import AdminNav from '../../../components/admin/AdminNav'
import Badge from '../../../components/ui/Badge'
import { buttonClassName } from '../../../components/ui/Button'
import { cardClassName } from '../../../components/ui/Card'
import EmptyState from '../../../components/ui/EmptyState'
import Pagination from '../../../components/ui/Pagination'
import AppLayout from '../../../layouts/AppLayout'
import { pageIntroClassName } from '../../../lib/styles'
import type { AdminActivityEntry, AdminCategory, Paginated } from '../../../types'

type IndexProps = {
    categories: Paginated<AdminCategory>
    activity: AdminActivityEntry[]
    timezone: string
}

export default function Index({ categories, activity, timezone }: IndexProps) {
    return (
        <AppLayout title="Categories">
            <Head title="Categories" />

            <div className="space-y-6">
                <AdminNav />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className={pageIntroClassName}>
                        Categories organize events in public filters and organizer event forms. Deactivate a category
                        to hide it from new selections without detaching its existing events.
                    </p>

                    <Link href="/admin/categories/create" className={buttonClassName()}>
                        New category
                    </Link>
                </div>

                {categories.data.length === 0 ? (
                    <EmptyState
                        title="No categories yet"
                        description="Create a category so organizers can classify events and attendees can filter by it."
                        action={
                            <Link href="/admin/categories/create" className={buttonClassName()}>
                                Create first category
                            </Link>
                        }
                    />
                ) : (
                    <ul className="space-y-4">
                        {categories.data.map((category) => (
                            <li key={category.id} className={cardClassName}>
                                <div className="flex flex-wrap items-start justify-between gap-4">
                                    <div className="min-w-0 flex-1 basis-64">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className="text-lg font-semibold tracking-tight break-words">
                                                {category.name}
                                            </h2>
                                            <Badge tone={category.is_active ? 'success' : 'neutral'}>
                                                {category.is_active ? 'Active' : 'Inactive'}
                                            </Badge>
                                        </div>

                                        <p className="mt-1 font-mono text-xs break-all text-subtle">
                                            {category.slug}
                                        </p>

                                        {category.description && (
                                            <p className="mt-2 max-w-2xl text-sm leading-relaxed break-words text-muted">
                                                {category.description}
                                            </p>
                                        )}

                                        <p className="mt-2 text-xs text-subtle tabular-nums">
                                            {category.events_count}{' '}
                                            {category.events_count === 1 ? 'event' : 'events'}
                                        </p>
                                    </div>

                                    <Link
                                        href={`/admin/categories/${category.id}/edit`}
                                        className={buttonClassName({ variant: 'secondary', className: 'px-3.5' })}
                                    >
                                        Edit
                                    </Link>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                <Pagination paginator={categories} />

                <section aria-labelledby="category-activity-heading" className={cardClassName}>
                    <div className="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 id="category-activity-heading" className="text-lg font-semibold tracking-tight">
                            Recent category activity
                        </h2>
                        <p className="text-xs text-subtle">Times shown in {timezone}</p>
                    </div>

                    {activity.length === 0 ? (
                        <p className="mt-3 text-sm leading-relaxed text-muted">
                            Category changes will appear here with the administrator and time.
                        </p>
                    ) : (
                        <ul className="mt-4 divide-y divide-line">
                            {activity.map((entry) => (
                                <li
                                    key={entry.id}
                                    className="flex flex-wrap items-baseline justify-between gap-2 py-3 first:pt-0 last:pb-0"
                                >
                                    <p className="text-sm break-words text-ink-soft">
                                        <span className="font-medium text-ink">{entry.actor_name}</span>{' '}
                                        {entry.action_label.toLowerCase()}{' '}
                                        <span className="font-medium text-ink">{entry.subject_label}</span>
                                    </p>
                                    <p className="text-xs text-subtle tabular-nums">
                                        {entry.created_at_display ?? 'Time unavailable'}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </AppLayout>
    )
}
