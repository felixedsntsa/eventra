import type { ComponentPropsWithRef } from 'react'
import { cn } from '../../lib/cn'
import { fieldClassName } from '../../lib/styles'

type InputProps = ComponentPropsWithRef<'input'> & {
    invalid?: boolean
}

export default function Input({ invalid = false, className, ...props }: InputProps) {
    return <input className={cn(fieldClassName(invalid), className)} aria-invalid={invalid || undefined} {...props} />
}
