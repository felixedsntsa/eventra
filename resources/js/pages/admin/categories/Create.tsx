import { Head, Link } from '@inertiajs/react'
import AdminNav from '../../../components/admin/AdminNav'
import CategoryForm from '../../../components/admin/CategoryForm'
import AppLayout from '../../../layouts/AppLayout'
import { textLinkClassName } from '../../../lib/styles'

export default function Create() {
    return (
        <AppLayout title="New category">
            <Head title="New category" />

            <div className="space-y-6">
                <AdminNav />

                <div>
                    <Link href="/admin/categories" className={textLinkClassName}>
                        Back to categories
                    </Link>
                </div>

                <CategoryForm submitLabel="Create category" />
            </div>
        </AppLayout>
    )
}
