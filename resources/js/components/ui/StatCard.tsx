import type { ReactNode } from 'react'
import { cn } from '../../lib/cn'
import { cardClassName } from './Card'

type StatCardProps = {
    label: string
    value: ReactNode
    detail?: ReactNode
    className?: string
}

export default function StatCard({ label, value, detail, className }: StatCardProps) {
    return (
        <div className={cn(cardClassName, className)}>
            <dt className="text-sm font-medium text-muted">{label}</dt>
            <dd className="mt-2 text-2xl font-semibold tracking-tight text-ink tabular-nums">{value}</dd>
            {detail && <dd className="mt-1 text-xs leading-relaxed text-muted">{detail}</dd>}
        </div>
    )
}
