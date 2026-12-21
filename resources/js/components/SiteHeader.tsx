import { Link, usePage } from '@inertiajs/react'
import type { ReactNode } from 'react'
import EventraLogo from './EventraLogo'
import { buttonClassName } from './ui/Button'
import ThemeToggle from './ui/ThemeToggle'
import { cn } from '../lib/cn'
import { focusRingClassName, navLinkClassName, textLinkClassName } from '../lib/styles'
import type { SharedProps } from '../types'

type NavLinkProps = {
    href: string
    active?: boolean
    children: ReactNode
}

function NavLink({ href, active = false, children }: NavLinkProps) {
    return (
        <Link href={href} aria-current={active ? 'page' : undefined} className={navLinkClassName(active)}>
            {children}
        </Link>
    )
}

type SiteHeaderProps = {
    minimal?: boolean
}

export default function SiteHeader({ minimal = false }: SiteHeaderProps) {
    const page = usePage<SharedProps>()
    const user = page.props.auth.user
    const path = page.url.split('?')[0]
    const isOrganizerPath = path === '/organizer' || path.startsWith('/organizer/')
    const isOnboardingPath = path.startsWith('/organizer/onboarding')

    return (
        <header className="sticky top-0 z-30 border-b border-line bg-surface">
            <div className="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3 sm:px-6">
                <Link
                    href="/"
                    className={cn('inline-flex items-center rounded-lg', focusRingClassName)}
                    aria-label="Eventra home"
                >
                    <EventraLogo className="h-8 w-auto" />
                </Link>

                {minimal ? (
                    <nav aria-label="Site actions" className="flex items-center gap-2">
                        <Link href="/" className={textLinkClassName}>
                            Back to home
                        </Link>
                        <ThemeToggle />
                    </nav>
                ) : (
                    <nav
                        aria-label="Primary"
                        className="flex flex-wrap items-center gap-1 text-sm font-medium sm:gap-2"
                    >
                        <NavLink href="/events" active={path === '/events' || path.startsWith('/events/')}>
                            Explore events
                        </NavLink>

                        {user === null ? (
                            <>
                                <NavLink
                                    href="/login"
                                    active={
                                        path.startsWith('/login') ||
                                        path.startsWith('/forgot-password') ||
                                        path.startsWith('/reset-password')
                                    }
                                >
                                    Sign in
                                </NavLink>
                                <Link
                                    href="/register"
                                    className={buttonClassName({ className: 'px-3 sm:px-3.5' })}
                                >
                                    Create account
                                </Link>
                            </>
                        ) : (
                            <>
                                {user.email_verified && (
                                    <NavLink href="/my/tickets" active={path.startsWith('/my/tickets')}>
                                        My tickets
                                    </NavLink>
                                )}

                                {user.email_verified && user.has_organizer_profile && (
                                    <NavLink
                                        href="/organizer"
                                        active={isOrganizerPath && !isOnboardingPath}
                                    >
                                        Organizer
                                    </NavLink>
                                )}

                                {user.email_verified && !user.has_organizer_profile && (
                                    <NavLink href="/organizer/onboarding" active={isOnboardingPath}>
                                        Become an organizer
                                    </NavLink>
                                )}

                                {user.is_platform_admin && (
                                    <NavLink href="/admin" active={path.startsWith('/admin')}>
                                        Admin
                                    </NavLink>
                                )}

                                <span className="hidden px-2 text-subtle md:inline" translate="no">
                                    {user.name}
                                </span>

                                <Link
                                    href="/logout"
                                    method="post"
                                    as="button"
                                    type="button"
                                    className={buttonClassName({
                                        variant: 'secondary',
                                        className: 'px-3 sm:px-3.5',
                                    })}
                                >
                                    Log out
                                </Link>
                            </>
                        )}

                        <ThemeToggle />
                    </nav>
                )}
            </div>
        </header>
    )
}
