import { Head, Link } from '@inertiajs/react'
import AdminNav from '../../../components/admin/AdminNav'
import AppLayout from '../../../layouts/AppLayout'
import { cn } from '../../../lib/cn'
import type { AdminActivityEntry, AdminCategory, Paginated } from '../../../types'

type IndexProps = {
    categories: Paginated<AdminCategory>
    activity: AdminActivityEntry[]
    timezone: string
}

const primaryButtonClassName =
    'inline-flex min-h-11 items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600'

const secondaryButtonClassName =
    'inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800'

export default function Index({ categories, activity, timezone }: IndexProps) {
    return (
        <AppLayout title="Categories">
            <Head title="Categories" />

            <div className="space-y-6">
                <AdminNav />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className="max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        Categories organize events in public filters and organizer event forms. Deactivate a category
                        to hide it from new selections without detaching its existing events.
                    </p>

                    <Link href="/admin/categories/create" className={primaryButtonClassName}>
                        New category
                    </Link>
                </div>

                {categories.data.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center dark:border-slate-700 dark:bg-slate-900">
                        <h2 className="text-lg font-semibold">No categories yet</h2>
                        <p className="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                            Create a category so organizers can classify events and attendees can filter by it.
                        </p>
                        <Link
                            href="/admin/categories/create"
                            className={`${primaryButtonClassName} mt-6`}
                        >
                            Create first category
                        </Link>
                    </div>
                ) : (
                    <ul className="space-y-3">
                        {categories.data.map((category) => (
                            <li
                                key={category.id}
                                className="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                            >
                                <div className="flex flex-wrap items-start justify-between gap-4">
                                    <div className="min-w-0">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className="text-lg font-semibold break-words">{category.name}</h2>
                                            <span
                                                className={cn(
                                                    'inline-flex shrink-0 rounded-md px-2 py-0.5 text-xs font-semibold',
                                                    category.is_active
                                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                                                        : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
                                                )}
                                            >
                                                {category.is_active ? 'Active' : 'Inactive'}
                                            </span>
                                        </div>

                                        <p className="mt-1 font-mono text-xs break-all text-slate-600 dark:text-slate-400">
                                            {category.slug}
                                        </p>

                                        {category.description && (
                                            <p className="mt-2 max-w-2xl text-sm leading-relaxed break-words text-slate-600 dark:text-slate-400">
                                                {category.description}
                                            </p>
                                        )}

                                        <p className="mt-2 text-xs text-slate-500 dark:text-slate-400">
                                            {category.events_count}{' '}
                                            {category.events_count === 1 ? 'event' : 'events'}
                                        </p>
                                    </div>

                                    <Link
                                        href={`/admin/categories/${category.id}/edit`}
                                        className={secondaryButtonClassName}
                                    >
                                        Edit
                                    </Link>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                {categories.total > 0 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 text-sm text-slate-600 dark:text-slate-400">
                        <span>
                            Showing {categories.from ?? 0}–{categories.to ?? 0} of {categories.total}
                        </span>

                        <div className="flex items-center gap-2">
                            {categories.prev_page_url && (
                                <Link
                                    href={categories.prev_page_url}
                                    preserveScroll
                                    className={secondaryButtonClassName}
                                >
                                    Previous
                                </Link>
                            )}
                            {categories.next_page_url && (
                                <Link
                                    href={categories.next_page_url}
                                    preserveScroll
                                    className={secondaryButtonClassName}
                                >
                                    Next
                                </Link>
                            )}
                        </div>
                    </div>
                )}

                <section
                    aria-labelledby="category-activity-heading"
                    className="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                >
                    <div className="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 id="category-activity-heading" className="text-lg font-semibold">
                            Recent category activity
                        </h2>
                        <p className="text-xs text-slate-500 dark:text-slate-400">Times shown in {timezone}</p>
                    </div>

                    {activity.length === 0 ? (
                        <p className="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                            Category changes will appear here with the administrator and time.
                        </p>
                    ) : (
                        <ul className="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
                            {activity.map((entry) => (
                                <li
                                    key={entry.id}
                                    className="flex flex-wrap items-baseline justify-between gap-2 py-3 first:pt-0 last:pb-0"
                                >
                                    <p className="text-sm break-words text-slate-700 dark:text-slate-300">
                                        <span className="font-medium">{entry.actor_name}</span>{' '}
                                        {entry.action_label.toLowerCase()}{' '}
                                        <span className="font-medium">{entry.subject_label}</span>
                                    </p>
                                    <p className="text-xs text-slate-500 dark:text-slate-400">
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
