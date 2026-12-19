import type { HTMLAttributes } from 'react'
import { cn } from '../../lib/cn'

export const cardClassName = 'rounded-xl border border-line bg-surface p-5 shadow-xs sm:p-6'

type CardProps = HTMLAttributes<HTMLDivElement>

export default function Card({ className, ...props }: CardProps) {
    return <div className={cn(cardClassName, className)} {...props} />
}
