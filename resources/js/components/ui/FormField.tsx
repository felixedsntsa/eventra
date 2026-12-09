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
            <label htmlFor={htmlFor} className="block text-sm font-medium text-slate-700 dark:text-slate-200">
                {label}
            </label>
            {children}
            {hint && !error && (
                <p id={`${htmlFor}-hint`} className="text-xs text-slate-500 dark:text-slate-400">
                    {hint}
                </p>
            )}
            {error && (
                <p id={`${htmlFor}-error`} className="text-xs font-medium text-red-600 dark:text-red-400" role="alert">
                    {error}
                </p>
            )}
        </div>
    )
}
