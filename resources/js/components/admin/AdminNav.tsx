import { Link, usePage } from '@inertiajs/react'
import { cn } from '../../lib/cn'
import { focusRingClassName } from '../../lib/styles'

const items = [
    { href: '/admin', label: 'Overview' },
    { href: '/admin/events', label: 'Events' },
    { href: '/admin/categories', label: 'Categories' },
    { href: '/admin/users', label: 'Users' },
]

export default function AdminNav() {
    const { url } = usePage()
    const path = url.split('?')[0]

    return (
        <nav
            aria-label="Platform administration"
            className="flex flex-wrap items-center gap-1 border-b border-line pb-1"
        >
            {items.map((item) => {
                const active = item.href === '/admin' ? path === '/admin' : path.startsWith(item.href)

                return (
                    <Link
                        key={item.href}
                        href={item.href}
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            'inline-flex min-h-11 items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                            active
                                ? 'bg-brand-soft text-brand-soft-ink'
                                : 'text-muted hover:bg-panel hover:text-ink',
                            focusRingClassName,
                        )}
                    >
                        {item.label}
                    </Link>
                )
            })}
        </nav>
    )
}
