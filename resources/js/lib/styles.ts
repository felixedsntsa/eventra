import { cn } from './cn'

export const focusRingClassName =
    'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus'

export function navLinkClassName(active: boolean): string {
    return cn(
        'inline-flex min-h-11 items-center rounded-lg px-2 py-2 text-sm font-medium whitespace-nowrap transition-colors sm:px-3',
        active ? 'bg-panel text-ink' : 'text-muted hover:bg-panel hover:text-ink',
        focusRingClassName,
    )
}

export function fieldClassName(invalid = false): string {
    return cn(
        'block min-h-11 w-full min-w-0 rounded-lg border bg-surface px-3.5 py-2 text-base text-ink transition-colors placeholder:text-subtle sm:text-sm disabled:cursor-not-allowed disabled:bg-panel disabled:text-muted',
        invalid
            ? 'border-danger-ink focus:border-danger-ink focus:ring-2 focus:ring-danger-line focus:outline-none'
            : 'border-control-line hover:border-subtle focus:border-focus focus:ring-2 focus:ring-brand-line focus:outline-none',
    )
}

export const textLinkClassName = cn(
    'inline-flex min-h-11 items-center gap-1.5 rounded-md text-sm font-medium text-muted transition-colors hover:text-ink',
    focusRingClassName,
)

export const inlineLinkClassName = cn(
    'rounded-sm font-medium text-brand transition-colors hover:text-brand-strong hover:underline hover:underline-offset-4',
    focusRingClassName,
)

export const pageIntroClassName = 'max-w-2xl text-sm leading-relaxed text-muted'
