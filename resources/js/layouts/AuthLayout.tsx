import { Link } from '@inertiajs/react'
import type { ReactNode } from 'react'
import EventraLogo from '../components/EventraLogo'

type AuthLayoutProps = {
    title: string
    description?: string
    children: ReactNode
}

export default function AuthLayout({ title, description, children }: AuthLayoutProps) {
    return (
        <div className="flex min-h-screen flex-col bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            <header className="mx-auto flex w-full max-w-6xl items-center justify-between px-6 py-6">
                <Link
                    href="/"
                    className="inline-flex items-center rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-500"
                >
                    <EventraLogo className="h-9 w-auto" />
                </Link>
                <Link
                    href="/"
                    className="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white"
                >
                    Back to home
                </Link>
            </header>

            <main className="mx-auto flex w-full max-w-md flex-1 flex-col justify-center px-6 pb-16">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">{title}</h1>
                    {description && <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">{description}</p>}
                </div>

                <div className="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    {children}
                </div>
            </main>
        </div>
    )
}
