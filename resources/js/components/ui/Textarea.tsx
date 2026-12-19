import type { TextareaHTMLAttributes } from 'react'
import { cn } from '../../lib/cn'
import { fieldClassName } from '../../lib/styles'

type TextareaProps = TextareaHTMLAttributes<HTMLTextAreaElement> & {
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
