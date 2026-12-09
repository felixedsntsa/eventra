import type { ReactNode } from 'react'
import { cn } from '../../lib/cn'

type AlertProps = {
    tone?: 'success' | 'error' | 'info'
    className?: string
    children: ReactNode
}

const TONES = {
    success:
        'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200',
    error: 'border-red-200 bg-red-50 text-red-900 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200',
    info: 'border-sky-200 bg-sky-50 text-sky-900 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-200',
} as const

export default function Alert({ tone = 'info', className, children }: AlertProps) {
    return (
        <div
            role={tone === 'error' ? 'alert' : 'status'}
            className={cn('rounded-lg border px-4 py-3 text-sm', TONES[tone], className)}
        >
            {children}
        </div>
    )
}
