import { Link, usePage } from '@inertiajs/react'
import { navLinkClassName } from '../../lib/styles'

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
                        className={navLinkClassName(active)}
                    >
                        {item.label}
                    </Link>
                )
            })}
        </nav>
    )
}
