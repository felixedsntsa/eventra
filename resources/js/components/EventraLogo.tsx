type EventraLogoProps = {
    /**
     * `auto` follows the operating system color scheme. Use `on-light` or
     * `on-dark` when the surrounding surface intentionally ignores the theme.
     */
    tone?: 'auto' | 'on-light' | 'on-dark'
    className?: string
}

const LOGOS = {
    'on-light': '/images/logo/eventra-horizontal-light.svg',
    'on-dark': '/images/logo/eventra-horizontal-dark.svg',
} as const

export default function EventraLogo({ tone = 'auto', className = 'h-9 w-auto' }: EventraLogoProps) {
    if (tone !== 'auto') {
        return <img src={LOGOS[tone]} alt="Eventra" width={252} height={64} className={className} />
    }

    return (
        <picture>
            <source media="(prefers-color-scheme: dark)" srcSet={LOGOS['on-dark']} />
            <img src={LOGOS['on-light']} alt="Eventra" width={252} height={64} className={className} />
        </picture>
    )
}
