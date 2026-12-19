import { Head, Link, usePage } from '@inertiajs/react'
import EventraLogo from '../components/EventraLogo'
import Alert from '../components/ui/Alert'
import { buttonClassName } from '../components/ui/Button'
import ThemeToggle from '../components/ui/ThemeToggle'
import { cn } from '../lib/cn'
import { focusRingClassName, inlineLinkClassName } from '../lib/styles'
import type { SharedProps } from '../types'

const landingNavLinkClassName = cn(
    'inline-flex min-h-11 items-center rounded-lg px-3 py-2 text-sm font-medium text-muted transition-colors hover:bg-panel hover:text-ink',
    focusRingClassName,
)

const WORKFLOW_STEPS = [
    {
        number: '01',
        title: 'Publish your event',
        description: 'Save a draft, complete the schedule and venue, then publish when registrations are ready.',
    },
    {
        number: '02',
        title: 'Collect free registrations',
        description: 'Attendees claim one ticket each while capacity is enforced in a database transaction.',
    },
    {
        number: '03',
        title: 'Scan at the door',
        description: 'Organizers or assigned staff scan the QR code. Each ticket checks in exactly once.',
    },
] as const

const GUARANTEES = [
    {
        title: 'Capacity that holds',
        description:
            'One active registration per attendee, checked inside a transaction so the last seat cannot be oversold.',
    },
    {
        title: 'Opaque QR tickets',
        description: 'Tickets use cryptographically secure tokens and public references, never sequential IDs.',
    },
    {
        title: 'Exactly-once check-in',
        description:
            'A second scan returns an already checked in result instead of creating a duplicate entry.',
    },
] as const

export default function Home() {
    const { auth, flash } = usePage<SharedProps>().props
    const user = auth.user

    return (
        <div className="flex min-h-screen flex-col bg-canvas text-ink">
            <Head title="Eventra" />

            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-ink focus:shadow-sm focus:outline focus:outline-2 focus:outline-focus"
            >
                Skip to main content
            </a>

            <header className="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6">
                <Link
                    href="/"
                    className={cn('inline-flex items-center rounded-lg', focusRingClassName)}
                    aria-label="Eventra home"
                >
                    <EventraLogo className="h-8 w-auto sm:h-9" />
                </Link>

                <nav aria-label="Primary" className="flex flex-wrap items-center gap-1 text-sm font-medium sm:gap-2">
                    <Link href="/events" className={landingNavLinkClassName}>
                        Explore events
                    </Link>

                    {user === null ? (
                        <>
                            <Link href="/login" className={landingNavLinkClassName}>
                                Sign in
                            </Link>
                            <Link href="/register" className={buttonClassName({ className: 'px-3.5' })}>
                                Create account
                            </Link>
                        </>
                    ) : (
                        <>
                            {user.email_verified && (
                                <Link href="/my/tickets" className={landingNavLinkClassName}>
                                    My tickets
                                </Link>
                            )}

                            {user.email_verified && user.has_organizer_profile && (
                                <Link href="/organizer" className={landingNavLinkClassName}>
                                    Organizer
                                </Link>
                            )}

                            {user.email_verified && !user.has_organizer_profile && (
                                <Link href="/organizer/onboarding" className={landingNavLinkClassName}>
                                    Become an organizer
                                </Link>
                            )}

                            {user.is_platform_admin && (
                                <Link href="/admin" className={landingNavLinkClassName}>
                                    Admin
                                </Link>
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
            </header>

            {user !== null && !user.email_verified && (
                <div className="mx-auto w-full max-w-6xl px-4 pb-2 sm:px-6">
                    <Alert tone="info">
                        Verify your email to unlock organizer tools.{' '}
                        <Link href="/email/verify" className={inlineLinkClassName}>
                            Resend the link
                        </Link>
                        .
                    </Alert>
                </div>
            )}

            {flash.success && (
                <div className="mx-auto w-full max-w-6xl px-4 pb-2 sm:px-6">
                    <Alert tone="success">{flash.success}</Alert>
                </div>
            )}

            {flash.error && (
                <div className="mx-auto w-full max-w-6xl px-4 pb-2 sm:px-6">
                    <Alert tone="error">{flash.error}</Alert>
                </div>
            )}

            <main id="main-content" tabIndex={-1} className="flex-1">
                <section className="mx-auto grid w-full max-w-6xl items-center gap-10 px-4 pb-16 pt-8 sm:px-6 sm:pt-12 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:gap-16 lg:py-20">
                    <div>
                        <p className="text-sm font-semibold text-brand">Free QR ticketing</p>
                        <h1 className="mt-4 text-4xl font-semibold tracking-tight text-balance sm:text-5xl lg:text-[3.5rem] lg:leading-[1.08]">
                            Publish an event. Hand out tickets. Scan at the door.
                        </h1>
                        <p className="mt-5 max-w-xl text-base leading-relaxed text-muted sm:text-lg">
                            Eventra keeps registration, free ticketing, and check-in in one place. No payments, no
                            paperwork, and no duplicate scans.
                        </p>

                        <div className="mt-8 flex flex-wrap gap-3">
                            {user === null && (
                                <>
                                    <Link href="/register" className={buttonClassName({ className: 'px-5' })}>
                                        Create a free account
                                    </Link>
                                    <Link
                                        href="/events"
                                        className={buttonClassName({ variant: 'secondary', className: 'px-5' })}
                                    >
                                        Browse events
                                    </Link>
                                </>
                            )}

                            {user !== null && !user.email_verified && (
                                <>
                                    <Link href="/email/verify" className={buttonClassName({ className: 'px-5' })}>
                                        Verify your email
                                    </Link>
                                    <Link
                                        href="/events"
                                        className={buttonClassName({ variant: 'secondary', className: 'px-5' })}
                                    >
                                        Browse events
                                    </Link>
                                </>
                            )}

                            {user !== null && user.email_verified && !user.has_organizer_profile && (
                                <>
                                    <Link
                                        href="/organizer/onboarding"
                                        className={buttonClassName({ className: 'px-5' })}
                                    >
                                        Become an organizer
                                    </Link>
                                    <Link
                                        href="/events"
                                        className={buttonClassName({ variant: 'secondary', className: 'px-5' })}
                                    >
                                        Browse events
                                    </Link>
                                </>
                            )}

                            {user !== null && user.email_verified && user.has_organizer_profile && (
                                <>
                                    <Link href="/organizer" className={buttonClassName({ className: 'px-5' })}>
                                        Open organizer dashboard
                                    </Link>
                                    <Link
                                        href="/events"
                                        className={buttonClassName({ variant: 'secondary', className: 'px-5' })}
                                    >
                                        Browse events
                                    </Link>
                                </>
                            )}
                        </div>

                        <p className="mt-6 text-xs font-medium text-subtle">
                            Free tickets · Opaque QR codes · Exactly-once check-in
                        </p>
                    </div>

                    <section
                        aria-labelledby="workflow-heading"
                        className="rounded-2xl border border-line bg-surface p-6 shadow-sm sm:p-8"
                    >
                        <h2 id="workflow-heading" className="text-sm font-semibold text-ink-soft">
                            How Eventra works
                        </h2>

                        <ol className="mt-6 space-y-6">
                            {WORKFLOW_STEPS.map((step) => (
                                <li key={step.number} className="flex gap-4">
                                    <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-accent-line bg-accent-soft text-xs font-semibold text-accent-ink tabular-nums">
                                        {step.number}
                                    </span>
                                    <div className="min-w-0">
                                        <h3 className="text-sm font-semibold text-ink">{step.title}</h3>
                                        <p className="mt-1 text-sm leading-relaxed text-muted">{step.description}</p>
                                    </div>
                                </li>
                            ))}
                        </ol>
                    </section>
                </section>

                <section aria-labelledby="guarantees-heading" className="border-y border-line bg-surface/60">
                    <div className="mx-auto w-full max-w-6xl px-4 py-12 sm:px-6 sm:py-14">
                        <h2 id="guarantees-heading" className="text-lg font-semibold tracking-tight sm:text-xl">
                            Built for reliable entry
                        </h2>

                        <div className="mt-8 grid gap-8 sm:grid-cols-3">
                            {GUARANTEES.map((item) => (
                                <article key={item.title}>
                                    <h3 className="text-sm font-semibold text-ink">{item.title}</h3>
                                    <p className="mt-2 text-sm leading-relaxed text-muted">{item.description}</p>
                                </article>
                            ))}
                        </div>
                    </div>
                </section>
            </main>

            <footer className="mx-auto w-full max-w-6xl px-4 py-8 text-xs text-subtle sm:px-6">
                Eventra · Free event registration and QR check-in.
            </footer>
        </div>
    )
}
