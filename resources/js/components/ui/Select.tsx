import type { SelectHTMLAttributes } from 'react'
import { cn } from '../../lib/cn'

type SelectProps = SelectHTMLAttributes<HTMLSelectElement> & {
    invalid?: boolean
}

export default function Select({ invalid = false, className, children, ...props }: SelectProps) {
    return (
        <select
            className={cn(
                'block w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition focus:outline-none focus:ring-2 dark:bg-slate-900 dark:text-slate-100',
                invalid
                    ? 'border-red-500 focus:border-red-500 focus:ring-red-200 dark:border-red-500 dark:focus:ring-red-900'
                    : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-200 dark:border-slate-700 dark:focus:border-indigo-400 dark:focus:ring-indigo-900',
                className,
            )}
            aria-invalid={invalid || undefined}
            {...props}
        >
            {children}
        </select>
    )
}
