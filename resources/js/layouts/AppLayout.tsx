import { Link, usePage } from '@inertiajs/react'
import type { ReactNode } from 'react'
import EventraLogo from '../components/EventraLogo'
import Alert from '../components/ui/Alert'
import type { SharedProps } from '../types'

type AppLayoutProps = {
    title: string
    children: ReactNode
}

const navLinkClassName =
    'rounded-md px-2 py-1 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white'

export default function AppLayout({ title, children }: AppLayoutProps) {
    const { auth, flash } = usePage<SharedProps>().props
    const user = auth.user

    return (
        <div className="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            <header className="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <div className="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-6 py-4">
                    <Link
                        href="/"
                        className="inline-flex items-center rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-500"
                    >
                        <EventraLogo className="h-8 w-auto" />
                    </Link>

                    <nav className="flex flex-wrap items-center gap-2 text-sm font-medium">
                        <Link href="/events" className={navLinkClassName}>
                            Explore events
                        </Link>

                        {user === null ? (
                            <>
                                <Link href="/login" className={navLinkClassName}>
                                    Sign in
                                </Link>
                                <Link
                                    href="/register"
                                    className="rounded-md bg-indigo-600 px-3 py-1 text-white transition hover:bg-indigo-500"
                                >
                                    Create account
                                </Link>
                            </>
                        ) : (
                            <>
                                {user.email_verified && (
                                    <Link href="/my/tickets" className={navLinkClassName}>
                                        My tickets
                                    </Link>
                                )}

                                {user.email_verified && user.has_organizer_profile && (
                                    <Link href="/organizer" className={navLinkClassName}>
                                        Organizer
                                    </Link>
                                )}

                                {user.email_verified && !user.has_organizer_profile && (
                                    <Link href="/organizer/onboarding" className={navLinkClassName}>
                                        Become an organizer
                                    </Link>
                                )}

                                {user.is_platform_admin && (
                                    <Link href="/admin" className={navLinkClassName}>
                                        Admin
                                    </Link>
                                )}

                                <span className="hidden text-slate-400 sm:inline">{user.name}</span>

                                <Link
                                    href="/logout"
                                    method="post"
                                    as="button"
                                    type="button"
                                    className="rounded-md border border-slate-300 px-3 py-1 text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                >
                                    Log out
                                </Link>
                            </>
                        )}
                    </nav>
                </div>
            </header>

            <main className="mx-auto max-w-5xl px-6 py-10">
                <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>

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
