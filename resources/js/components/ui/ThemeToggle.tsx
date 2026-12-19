import { useEffect, useState } from 'react'
import { cn } from '../../lib/cn'
import { focusRingClassName } from '../../lib/styles'
import { applyTheme, getStoredTheme, persistTheme, resolveInitialTheme, type Theme } from '../../lib/theme'

function initialTheme(): Theme {
    const current = document.documentElement.dataset.theme

    if (current === 'light' || current === 'dark') {
        return current
    }

    const resolved = resolveInitialTheme()
    applyTheme(resolved)

    return resolved
}

function SunIcon() {
    return (
        <svg
            aria-hidden="true"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth={1.8}
            strokeLinecap="round"
            strokeLinejoin="round"
            className="h-5 w-5"
        >
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41" />
        </svg>
    )
}

function MoonIcon() {
    return (
        <svg
            aria-hidden="true"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth={1.8}
            strokeLinecap="round"
            strokeLinejoin="round"
            className="h-5 w-5"
        >
            <path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5a8.5 8.5 0 1 0 10.7 10.7Z" />
        </svg>
    )
}

export default function ThemeToggle() {
    const [theme, setTheme] = useState<Theme>(initialTheme)
    const isDark = theme === 'dark'
    const label = isDark ? 'Switch to light mode' : 'Switch to dark mode'

    useEffect(() => {
        const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)')

        function handleSystemChange(event: MediaQueryListEvent): void {
            if (getStoredTheme() !== null) {
                return
            }

            const nextTheme: Theme = event.matches ? 'dark' : 'light'
            applyTheme(nextTheme)
            setTheme(nextTheme)
        }

        mediaQuery.addEventListener('change', handleSystemChange)

        return () => mediaQuery.removeEventListener('change', handleSystemChange)
    }, [])

    function toggleTheme(): void {
        const nextTheme: Theme = isDark ? 'light' : 'dark'

        persistTheme(nextTheme)
        applyTheme(nextTheme)
        setTheme(nextTheme)
    }

    return (
        <button
            type="button"
            aria-label="Dark mode"
            aria-pressed={isDark}
            title={label}
            onClick={toggleTheme}
            className={cn(
                'inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-line bg-surface text-muted shadow-xs transition-colors hover:bg-panel hover:text-ink',
                focusRingClassName,
            )}
        >
            {isDark ? <SunIcon /> : <MoonIcon />}
        </button>
    )
}
