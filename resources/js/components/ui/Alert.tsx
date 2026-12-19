import type { ReactNode } from 'react'
import { cn } from '../../lib/cn'

type AlertTone = 'success' | 'error' | 'info'

type AlertProps = {
    tone?: AlertTone
    className?: string
    children: ReactNode
}

const TONES: Record<AlertTone, string> = {
    success: 'border-success-line bg-success-soft text-success-ink',
    error: 'border-danger-line bg-danger-soft text-danger-ink',
    info: 'border-info-line bg-info-soft text-info-ink',
} as const

export default function Alert({ tone = 'info', className, children }: AlertProps) {
    return (
        <div
            role={tone === 'error' ? 'alert' : 'status'}
            className={cn('rounded-lg border px-4 py-3 text-sm leading-relaxed', TONES[tone], className)}
        >
            {children}
        </div>
    )
}
