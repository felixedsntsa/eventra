import { Head } from '@inertiajs/react'
import EventraLogo from '../components/EventraLogo'

type FeatureCardProps = {
    title: string
    description: string
}

export default function Home() {
    return (
        <>
            <Head title="Eventra" />

            <div className="min-h-screen bg-slate-950 text-slate-100">
                <header className="mx-auto flex max-w-6xl items-center justify-between px-6 py-6">
                    <EventraLogo tone="on-dark" className="h-8 w-auto sm:h-9" />
                    <span className="rounded-full border border-slate-700 px-3 py-1 text-xs font-medium text-slate-300">
                        Foundation baseline
                    </span>
                </header>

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
