import type { ComponentPropsWithRef } from 'react'
import { cn } from '../../lib/cn'
import { fieldClassName } from '../../lib/styles'

type TextareaProps = ComponentPropsWithRef<'textarea'> & {
    invalid?: boolean
}

export default function Textarea({ invalid = false, className, ...props }: TextareaProps) {
    return (
        <textarea
            className={cn(fieldClassName(invalid), 'resize-y', className)}
            aria-invalid={invalid || undefined}
            {...props}
        />
    )
}
