import type { ButtonHTMLAttributes } from 'react'
import { cn } from '../../lib/cn'
import { focusRingClassName } from '../../lib/styles'

export type ButtonVariant = 'primary' | 'secondary' | 'ghost' | 'destructive'

const VARIANTS: Record<ButtonVariant, string> = {
    primary:
        'bg-brand-solid text-white shadow-xs hover:bg-brand-solid-hover focus-visible:outline-focus',
    secondary:
        'border border-line-strong bg-surface text-ink-soft shadow-xs hover:bg-panel focus-visible:outline-focus',
    ghost: 'text-muted hover:bg-panel hover:text-ink focus-visible:outline-focus',
    destructive:
        'border border-danger-line bg-surface text-danger-ink shadow-xs hover:bg-danger-soft focus-visible:outline-focus',
}

const BASE =
    'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-60'

type ButtonClassNameOptions = {
    variant?: ButtonVariant
    className?: string
}

export function buttonClassName({ variant = 'primary', className }: ButtonClassNameOptions = {}): string {
    return cn(BASE, VARIANTS[variant], className)
}

type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
    variant?: ButtonVariant
}

export { focusRingClassName }

export default function Button({ variant = 'primary', className, type = 'button', ...props }: ButtonProps) {
    return <button type={type} className={buttonClassName({ variant, className })} {...props} />
}
