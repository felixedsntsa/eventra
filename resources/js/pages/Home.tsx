import { Head, Link, usePage } from '@inertiajs/react'
import EventraLogo from '../components/EventraLogo'
import Alert from '../components/ui/Alert'
import type { SharedProps } from '../types'

type FeatureCardProps = {
    title: string
    description: string
}

const navLinkClassName =
    'rounded-lg px-3 py-2 text-slate-300 transition hover:bg-slate-900 hover:text-white'

export default function Home() {
    const { auth, flash } = usePage<SharedProps>().props
    const user = auth.user

    return (
        <>
            <Head title="Eventra" />

            <div className="min-h-screen bg-slate-950 text-slate-100">
                <header className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-6 py-6">
                    <EventraLogo tone="on-dark" className="h-8 w-auto sm:h-9" />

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
                                    className="rounded-lg bg-indigo-500 px-3 py-2 font-semibold text-white transition hover:bg-indigo-400"
                                >
                                    Create account
                                </Link>
                            </>
                        ) : (
                            <>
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

                                <span className="hidden px-2 text-slate-500 sm:inline">{user.name}</span>

                                <Link
                                    href="/logout"
                                    method="post"
                                    as="button"
                                    type="button"
                                    className="rounded-lg border border-slate-700 px-3 py-2 text-slate-200 transition hover:bg-slate-900"
                                >
                                    Log out
                                </Link>
                            </>
                        )}
                    </nav>
                </header>

                {user !== null && !user.email_verified && (
                    <div className="mx-auto max-w-6xl px-6 pb-2">
                        <Alert tone="info" className="border-indigo-900 bg-indigo-950/60 text-indigo-200">
                            Verify your email to unlock organizer tools.{' '}
                            <Link href="/email/verify" className="font-semibold underline">
                                Resend the link
                            </Link>
                            .
                        </Alert>
                    </div>
                )}

                {flash.success && (
                    <div className="mx-auto max-w-6xl px-6 pb-2">
                        <Alert tone="success" className="border-emerald-900 bg-emerald-950/60 text-emerald-200">
                            {flash.success}
                        </Alert>
                    </div>
                )}

                {flash.error && (
                    <div className="mx-auto max-w-6xl px-6 pb-2">
                        <Alert tone="error" className="border-red-900 bg-red-950/60 text-red-200">
                            {flash.error}
                        </Alert>
                    </div>
                )}

                <main className="mx-auto flex max-w-6xl flex-col gap-10 px-6 pb-20 pt-10">
                    <section className="max-w-2xl">
                        <p className="text-sm font-semibold uppercase tracking-[0.2em] text-indigo-400">
                            Free QR ticketing
                        </p>
                        <h1 className="mt-4 text-4xl font-bold tracking-tight sm:text-5xl">
                            Publish an event. Hand out tickets. Scan at the door.
                        </h1>
                        <p className="mt-4 text-lg leading-relaxed text-slate-300">
                            Eventra keeps registration, ticketing, and check-in in one place — no payments,
                            no paperwork, no duplicate scans.
                        </p>

                        <div className="mt-8 flex flex-wrap gap-3">
                            <Link
                                href="/events"
                                className="rounded-lg border border-slate-700 px-5 py-2.5 text-sm font-semibold text-slate-200 transition hover:bg-slate-900"
                            >
                                Browse events
                            </Link>

                            {user === null && (
                                <Link
                                    href="/register"
                                    className="rounded-lg bg-indigo-500 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-400"
                                >
                                    Get started free
                                </Link>
                            )}

                            {user !== null && !user.email_verified && (
                                <Link
                                    href="/email/verify"
                                    className="rounded-lg bg-indigo-500 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-400"
                                >
                                    Verify your email
                                </Link>
                            )}

                            {user !== null && user.email_verified && !user.has_organizer_profile && (
                                <Link
                                    href="/organizer/onboarding"
                                    className="rounded-lg bg-indigo-500 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-400"
                                >
                                    Become an organizer
                                </Link>
                            )}

                            {user !== null && user.email_verified && user.has_organizer_profile && (
                                <Link
                                    href="/organizer"
                                    className="rounded-lg bg-indigo-500 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-400"
                                >
                                    Open organizer dashboard
                                </Link>
                            )}

                            {user === null && (
                                <Link
                                    href="/login"
                                    className="rounded-lg border border-slate-700 px-5 py-2.5 text-sm font-semibold text-slate-200 transition hover:bg-slate-900"
                                >
                                    Sign in
                                </Link>
                            )}
                        </div>
                    </section>

                    <section className="grid gap-4 sm:grid-cols-3">
                        <FeatureCard
                            title="One ticket per attendee"
                            description="Capacity is enforced in a database transaction, so the last seat cannot be oversold."
                        />
                        <FeatureCard
                            title="Opaque QR codes"
                            description="Tickets are addressed by public references, never sequential IDs."
                        />
                        <FeatureCard
                            title="Exactly-once check-in"
                            description="A second scan returns already checked in instead of creating a duplicate entry."
                        />
                    </section>
                </main>
            </div>
        </>
    )
}

function FeatureCard({ title, description }: FeatureCardProps) {
    return (
        <article className="rounded-2xl border border-slate-800 bg-slate-900/60 p-6">
            <h2 className="text-sm font-semibold text-slate-100">{title}</h2>
            <p className="mt-2 text-sm leading-relaxed text-slate-400">{description}</p>
        </article>
    )
}
