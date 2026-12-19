import type { ReactNode } from 'react'
import { cn } from '../../lib/cn'

type EmptyStateProps = {
    title: string
    description: string
    action?: ReactNode
    headingLevel?: 'h2' | 'h3'
    className?: string
}

export default function EmptyState({
    title,
    description,
    action,
    headingLevel = 'h2',
    className,
}: EmptyStateProps) {
    const Heading = headingLevel

    return (
        <div
            className={cn(
                'rounded-xl border border-dashed border-line-strong bg-surface px-6 py-10 text-center sm:py-12',
                className,
            )}
        >
            <Heading className="text-base font-semibold text-ink sm:text-lg">{title}</Heading>
            <p className="mx-auto mt-2 max-w-md text-sm leading-relaxed text-muted">{description}</p>
            {action && <div className="mt-6 flex flex-wrap justify-center gap-3">{action}</div>}
        </div>
    )
}
