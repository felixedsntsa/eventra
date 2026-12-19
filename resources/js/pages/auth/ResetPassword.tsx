import { Head, Link, useForm } from '@inertiajs/react'
import type { FormEvent } from 'react'
import Button from '../../components/ui/Button'
import FormField from '../../components/ui/FormField'
import Input from '../../components/ui/Input'
import AuthLayout from '../../layouts/AuthLayout'
import { isFinePointer } from '../../lib/focus'
import { textLinkClassName } from '../../lib/styles'

type ResetPasswordProps = {
    token: string
    email: string
}

export default function ResetPassword({ token, email }: ResetPasswordProps) {
    const { data, setData, post, processing, errors } = useForm({
        token,
        email,
        password: '',
        password_confirmation: '',
    })

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault()
        post('/reset-password')
    }

    return (
        <AuthLayout title="Choose a new password" description="Set a new password for your Eventra account.">
            <Head title="Reset password" />

            <form onSubmit={submit} className="space-y-4" noValidate>
                <FormField label="Email address" htmlFor="email" error={errors.email}>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        autoComplete="email"
                        spellCheck={false}
                        required
                        value={data.email}
                        onChange={(event) => setData('email', event.target.value)}
                        invalid={Boolean(errors.email)}
                        aria-describedby={errors.email ? 'email-error' : undefined}
                    />
                </FormField>

                <FormField
                    label="New password"
                    htmlFor="password"
                    error={errors.password}
                    hint="Use at least 8 characters."
                >
                    <Input
                        id="password"
                        type="password"
                        name="password"
                        autoComplete="new-password"
                        required
                        autoFocus={isFinePointer()}
                        value={data.password}
                        onChange={(event) => setData('password', event.target.value)}
                        invalid={Boolean(errors.password)}
                        aria-describedby={errors.password ? 'password-error' : 'password-hint'}
                    />
                </FormField>

                <FormField
                    label="Confirm new password"
                    htmlFor="password_confirmation"
                    error={errors.password_confirmation}
                >
                    <Input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        autoComplete="new-password"
                        required
                        value={data.password_confirmation}
                        onChange={(event) => setData('password_confirmation', event.target.value)}
                        invalid={Boolean(errors.password_confirmation)}
                        aria-describedby={errors.password_confirmation ? 'password_confirmation-error' : undefined}
                    />
                </FormField>

                <Button type="submit" disabled={processing} className="w-full">
                    {processing ? 'Resetting password…' : 'Reset password'}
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
