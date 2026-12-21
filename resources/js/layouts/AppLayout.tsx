import { usePage } from '@inertiajs/react'
import type { ReactNode } from 'react'
import SiteHeader from '../components/SiteHeader'
import Alert from '../components/ui/Alert'
import type { SharedProps } from '../types'

type AppLayoutProps = {
    title: string
    children: ReactNode
}

export default function AppLayout({ title, children }: AppLayoutProps) {
    const { flash } = usePage<SharedProps>().props

    return (
        <div className="min-h-screen bg-canvas text-ink">
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-ink focus:outline focus:outline-2 focus:outline-focus"
            >
                Skip to main content
            </a>

            <SiteHeader />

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
