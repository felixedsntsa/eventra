import { Head, Link } from '@inertiajs/react'
import AdminNav from '../../../components/admin/AdminNav'
import CategoryForm from '../../../components/admin/CategoryForm'
import Badge from '../../../components/ui/Badge'
import AppLayout from '../../../layouts/AppLayout'
import { textLinkClassName } from '../../../lib/styles'
import type { AdminCategory } from '../../../types'

type EditProps = {
    category: AdminCategory
}

export default function Edit({ category }: EditProps) {
    return (
        <AppLayout title="Edit category">
            <Head title={`Edit ${category.name}`} />

            <div className="space-y-6">
                <AdminNav />

                <div className="flex flex-wrap items-center gap-3">
                    <Badge tone={category.is_active ? 'success' : 'neutral'}>
                        {category.is_active ? 'Active' : 'Inactive'}
                    </Badge>
                    <span className="text-sm text-muted tabular-nums">
                        {category.events_count} {category.events_count === 1 ? 'event' : 'events'} use this category
                    </span>
                    <Link href="/admin/categories" className={textLinkClassName}>
                        Back to categories
                    </Link>
                </div>

                <CategoryForm category={category} submitLabel="Save changes" />
            </div>
        </AppLayout>
    )
}
