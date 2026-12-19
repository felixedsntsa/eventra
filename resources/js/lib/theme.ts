export type Theme = 'light' | 'dark'

export const THEME_STORAGE_KEY = 'eventra-theme'

export const THEME_COLORS: Record<Theme, string> = {
    light: '#f8fafc',
    dark: '#020617',
}

export function isTheme(value: string | null): value is Theme {
    return value === 'light' || value === 'dark'
}

export function getStoredTheme(): Theme | null {
    try {
        const stored = window.localStorage.getItem(THEME_STORAGE_KEY)

        return isTheme(stored) ? stored : null
    } catch {
        return null
    }
}

export function systemTheme(): Theme {
    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
}

export function resolveInitialTheme(): Theme {
    return getStoredTheme() ?? systemTheme()
}

export function applyTheme(theme: Theme): void {
    const root = document.documentElement
    root.dataset.theme = theme
    root.style.colorScheme = theme

    const themeColorMeta = document.querySelector<HTMLMetaElement>('meta[name="theme-color"]')
    if (themeColorMeta) {
        themeColorMeta.content = THEME_COLORS[theme]
    }
}

export function persistTheme(theme: Theme): void {
    try {
        window.localStorage.setItem(THEME_STORAGE_KEY, theme)
    } catch {
        // Storage can be unavailable in private browsing or embedded contexts.
    }
}
