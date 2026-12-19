import type { ReactNode } from 'react'
import { cn } from '../../lib/cn'

export type BadgeTone = 'neutral' | 'primary' | 'success' | 'info' | 'warning' | 'danger'

const TONES: Record<BadgeTone, string> = {
    neutral: 'bg-neutral-soft text-neutral-ink ring-neutral-line',
    primary: 'bg-brand-soft text-brand-soft-ink ring-brand-line',
    success: 'bg-success-soft text-success-ink ring-success-line',
    info: 'bg-info-soft text-info-ink ring-info-line',
    warning: 'bg-warning-soft text-warning-ink ring-warning-line',
    danger: 'bg-danger-soft text-danger-ink ring-danger-line',
}

type BadgeProps = {
    tone?: BadgeTone
    className?: string
    children: ReactNode
}

export default function Badge({ tone = 'neutral', className, children }: BadgeProps) {
    return (
        <span
            className={cn(
                'inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset',
                TONES[tone],
                className,
            )}
        >
            {children}
        </span>
    )
}
