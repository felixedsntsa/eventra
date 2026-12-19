import { Link, usePage } from '@inertiajs/react'
import type { ReactNode } from 'react'
import EventraLogo from '../components/EventraLogo'
import Alert from '../components/ui/Alert'
import { buttonClassName } from '../components/ui/Button'
import ThemeToggle from '../components/ui/ThemeToggle'
import { cn } from '../lib/cn'
import { focusRingClassName } from '../lib/styles'
import type { SharedProps } from '../types'

type AppLayoutProps = {
    title: string
    children: ReactNode
}

type NavLinkProps = {
    href: string
    active?: boolean
    children: ReactNode
}

function NavLink({ href, active = false, children }: NavLinkProps) {
    return (
        <Link
            href={href}
            aria-current={active ? 'page' : undefined}
            className={cn(
                'inline-flex min-h-11 items-center rounded-lg px-3 py-2 transition-colors',
                active
                    ? 'bg-brand-soft text-brand-soft-ink'
                    : 'text-muted hover:bg-panel hover:text-ink',
                focusRingClassName,
            )}
        >
            {children}
        </Link>
    )
}

export default function AppLayout({ title, children }: AppLayoutProps) {
    const page = usePage<SharedProps>()
    const { auth, flash } = page.props
    const user = auth.user
    const path = page.url.split('?')[0]

    const isOrganizerPath = path === '/organizer' || path.startsWith('/organizer/')
    const isOnboardingPath = path.startsWith('/organizer/onboarding')

    return (
        <div className="min-h-screen bg-canvas text-ink">
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-ink focus:shadow-sm focus:outline focus:outline-2 focus:outline-focus"
            >
                Skip to main content
            </a>

            <header className="border-b border-line bg-surface/90 backdrop-blur lg:sticky lg:top-0 lg:z-30">
                <div className="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3 sm:px-6">
                    <Link
                        href="/"
                        className={cn('inline-flex items-center rounded-lg', focusRingClassName)}
                        aria-label="Eventra home"
                    >
                        <EventraLogo className="h-8 w-auto" />
                    </Link>

                    <nav aria-label="Primary" className="flex flex-wrap items-center gap-1 text-sm font-medium sm:gap-2">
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
                                    className={buttonClassName({ className: 'px-3.5' })}
                                >
                                    Create account
                                </Link>
                            </>
                        ) : (
                            <>
                                {user.email_verified && (
                                    <NavLink
                                        href="/my/tickets"
                                        active={path.startsWith('/my/tickets')}
                                    >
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
                                    className={buttonClassName({ variant: 'secondary', className: 'px-3.5' })}
                                >
                                    Log out
                                </Link>
                            </>
                        )}

                        <ThemeToggle />
                    </nav>
                </div>
            </header>

            <main
                id="main-content"
                tabIndex={-1}
                className="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 sm:py-10"
            >
                <h1 className="text-2xl font-semibold tracking-tight text-balance sm:text-3xl">{title}</h1>

                {flash.success && (
                    <Alert tone="success" className="mt-6">
                        {flash.success}
                    </Alert>
                )}

                {flash.error && (
                    <Alert tone="error" className="mt-6">
                        {flash.error}
                    </Alert>
                )}

                <div className="mt-8">{children}</div>
            </main>
        </div>
    )
}
