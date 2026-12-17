import { Head, Link } from '@inertiajs/react'
import AdminNav from '../../../components/admin/AdminNav'
import CategoryForm from '../../../components/admin/CategoryForm'
import AppLayout from '../../../layouts/AppLayout'
import { cn } from '../../../lib/cn'
import type { AdminCategory } from '../../../types'

type EditProps = {
    category: AdminCategory
}

const backLinkClassName =
    'inline-flex min-h-11 items-center text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'

export default function Edit({ category }: EditProps) {
    return (
        <AppLayout title="Edit category">
            <Head title={`Edit ${category.name}`} />

            <div className="space-y-6">
                <AdminNav />

                <div className="flex flex-wrap items-center gap-3">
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
                    <span className="text-sm text-slate-600 dark:text-slate-400">
                        {category.events_count} {category.events_count === 1 ? 'event' : 'events'} use this category
                    </span>
                    <Link href="/admin/categories" className={backLinkClassName}>
                        Back to categories
                    </Link>
                </div>

                <CategoryForm category={category} submitLabel="Save changes" />
            </div>
        </AppLayout>
    )
}
