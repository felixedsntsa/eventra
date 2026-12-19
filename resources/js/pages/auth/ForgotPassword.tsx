import { Head, Link, useForm } from '@inertiajs/react'
import type { FormEvent } from 'react'
import Alert from '../../components/ui/Alert'
import Button from '../../components/ui/Button'
import FormField from '../../components/ui/FormField'
import Input from '../../components/ui/Input'
import AuthLayout from '../../layouts/AuthLayout'
import { isFinePointer } from '../../lib/focus'
import { textLinkClassName } from '../../lib/styles'

type ForgotPasswordProps = {
    status?: string | null
}

export default function ForgotPassword({ status }: ForgotPasswordProps) {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
    })

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault()
        post('/forgot-password')
    }

    return (
        <AuthLayout
            title="Reset your password"
            description="We will email you a secure link to choose a new password."
        >
            <Head title="Forgot password" />

            {status && (
                <Alert tone="success" className="mb-4">
                    {status}
                </Alert>
            )}

            <form onSubmit={submit} className="space-y-4" noValidate>
                <FormField label="Email address" htmlFor="email" error={errors.email}>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        autoComplete="email"
                        spellCheck={false}
                        required
                        autoFocus={isFinePointer()}
                        value={data.email}
                        onChange={(event) => setData('email', event.target.value)}
                        invalid={Boolean(errors.email)}
                        aria-describedby={errors.email ? 'email-error' : undefined}
                    />
                </FormField>

                <Button type="submit" disabled={processing} className="w-full">
                    {processing ? 'Sending link…' : 'Email password reset link'}
                </Button>
            </form>

            <p className="mt-6 text-center text-sm text-muted">
                <Link href="/login" className={textLinkClassName}>
                    Back to sign in
                </Link>
            </p>
        </AuthLayout>
    )
}
