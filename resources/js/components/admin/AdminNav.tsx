import { Link, usePage } from '@inertiajs/react'
import { cn } from '../../lib/cn'

const items = [
    { href: '/admin', label: 'Overview' },
    { href: '/admin/categories', label: 'Categories' },
]

export default function AdminNav() {
    const { url } = usePage()
    const path = url.split('?')[0]

    return (
        <nav aria-label="Platform administration" className="flex flex-wrap gap-2">
            {items.map((item) => {
                const active = item.href === '/admin' ? path === '/admin' : path.startsWith(item.href)

                return (
                    <Link
                        key={item.href}
                        href={item.href}
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            'inline-flex min-h-11 items-center rounded-lg px-3 py-2 text-sm font-medium transition',
                            active
                                ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white',
                        )}
                    >
                        {item.label}
                    </Link>
                )
            })}
        </nav>
    )
}
