import type { ReactNode } from 'react'

type FormFieldProps = {
    label: string
    htmlFor: string
    error?: string
    hint?: string
    children: ReactNode
}

export default function FormField({ label, htmlFor, error, hint, children }: FormFieldProps) {
    return (
        <div className="space-y-1.5">
            <label htmlFor={htmlFor} className="block text-sm font-medium text-ink-soft">
                {label}
            </label>
            {children}
            {hint && !error && (
                <p id={`${htmlFor}-hint`} className="text-xs leading-relaxed text-subtle">
                    {hint}
                </p>
            )}
            {error && (
                <p id={`${htmlFor}-error`} className="text-xs font-medium text-danger-ink" role="alert">
                    {error}
                </p>
            )}
        </div>
    )
}
