import type { ReactNode } from 'react'
import SiteHeader from '../components/SiteHeader'

type AuthLayoutProps = {
    title: string
    description?: string
    children: ReactNode
}

export default function AuthLayout({ title, description, children }: AuthLayoutProps) {
    return (
        <div className="flex min-h-screen flex-col bg-canvas text-ink">
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-ink focus:outline focus:outline-2 focus:outline-focus"
            >
                Skip to main content
            </a>

            <SiteHeader minimal />

            <main
                id="main-content"
                tabIndex={-1}
                className="mx-auto flex w-full max-w-md flex-1 flex-col justify-center px-4 pb-16 pt-10 sm:px-6"
            >
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight text-balance sm:text-3xl">{title}</h1>
                    {description && <p className="mt-2 text-sm leading-relaxed text-muted">{description}</p>}
                </div>

                <div className="mt-6 rounded-xl border border-line bg-surface p-6 sm:p-8">{children}</div>
            </main>
        </div>
    )
}
