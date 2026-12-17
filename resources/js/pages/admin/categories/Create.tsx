import { Head, Link } from '@inertiajs/react'
import AdminNav from '../../../components/admin/AdminNav'
import CategoryForm from '../../../components/admin/CategoryForm'
import AppLayout from '../../../layouts/AppLayout'

const backLinkClassName =
    'inline-flex min-h-11 items-center text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'

export default function Create() {
    return (
        <AppLayout title="New category">
            <Head title="New category" />

            <div className="space-y-6">
                <AdminNav />

                <div>
                    <Link href="/admin/categories" className={backLinkClassName}>
                        Back to categories
                    </Link>
                </div>

                <CategoryForm submitLabel="Create category" />
            </div>
        </AppLayout>
    )
}
