import { Head, Link, useForm } from '@inertiajs/react'
import type { FormEvent } from 'react'
import Button from '../../components/ui/Button'
import FormField from '../../components/ui/FormField'
import Input from '../../components/ui/Input'
import AuthLayout from '../../layouts/AuthLayout'
import { isFinePointer } from '../../lib/focus'
import { inlineLinkClassName } from '../../lib/styles'

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    })

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault()

        post('/register', {
            onFinish: () => reset('password', 'password_confirmation'),
        })
    }

    return (
        <AuthLayout
            title="Create your account"
            description="Free to join. No payment details required."
        >
            <Head title="Create account" />

            <form onSubmit={submit} className="space-y-4" noValidate>
                <FormField label="Full name" htmlFor="name" error={errors.name}>
                    <Input
                        id="name"
                        name="name"
                        autoComplete="name"
                        required
                        autoFocus={isFinePointer()}
                        value={data.name}
                        onChange={(event) => setData('name', event.target.value)}
                        invalid={Boolean(errors.name)}
                        aria-describedby={errors.name ? 'name-error' : undefined}
                    />
                </FormField>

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
                    label="Password"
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
                        value={data.password}
                        onChange={(event) => setData('password', event.target.value)}
                        invalid={Boolean(errors.password)}
                        aria-describedby={errors.password ? 'password-error' : 'password-hint'}
                    />
                </FormField>

                <FormField
                    label="Confirm password"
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
                    {processing ? 'Creating account…' : 'Create account'}
                </Button>
            </form>

            <p className="mt-6 text-center text-sm text-muted">
                Already have an account?{' '}
                <Link href="/login" className={inlineLinkClassName}>
                    Sign in
                </Link>
            </p>
        </AuthLayout>
    )
}
