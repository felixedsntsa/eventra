import type { ComponentPropsWithRef } from 'react'
import { cn } from '../../lib/cn'
import { focusRingClassName } from '../../lib/styles'

export type ButtonVariant = 'primary' | 'secondary' | 'ghost' | 'destructive'

const VARIANTS: Record<ButtonVariant, string> = {
    primary: 'bg-brand-solid text-white hover:bg-brand-solid-hover',
    secondary: 'border border-control-line bg-surface text-ink-soft hover:bg-panel',
    ghost: 'text-muted hover:bg-panel hover:text-ink',
    destructive: 'border border-danger-line bg-surface text-danger-ink hover:bg-danger-soft',
}

const BASE = cn(
    'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-60',
    focusRingClassName,
)

type ButtonClassNameOptions = {
    variant?: ButtonVariant
    className?: string
}

export function buttonClassName({ variant = 'primary', className }: ButtonClassNameOptions = {}): string {
    return cn(BASE, VARIANTS[variant], className)
}

type ButtonProps = ComponentPropsWithRef<'button'> & {
    variant?: ButtonVariant
}

export { focusRingClassName }

export default function Button({ variant = 'primary', className, type = 'button', ...props }: ButtonProps) {
    return <button type={type} className={buttonClassName({ variant, className })} {...props} />
}
