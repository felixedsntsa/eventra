import type { SelectHTMLAttributes } from 'react'
import { cn } from '../../lib/cn'
import { fieldClassName } from '../../lib/styles'

type SelectProps = SelectHTMLAttributes<HTMLSelectElement> & {
    invalid?: boolean
}

export default function Select({ invalid = false, className, children, ...props }: SelectProps) {
    return (
        <select className={cn(fieldClassName(invalid), className)} aria-invalid={invalid || undefined} {...props}>
            {children}
        </select>
    )
}
