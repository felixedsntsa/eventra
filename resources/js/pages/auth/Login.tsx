import { Head, Link, useForm } from '@inertiajs/react'
import type { FormEvent } from 'react'
import Alert from '../../components/ui/Alert'
import Button from '../../components/ui/Button'
import FormField from '../../components/ui/FormField'
import Input from '../../components/ui/Input'
import AuthLayout from '../../layouts/AuthLayout'
import { isFinePointer } from '../../lib/focus'
import { inlineLinkClassName, textLinkClassName } from '../../lib/styles'

type LoginProps = {
    canResetPassword: boolean
    status?: string | null
}

export default function Login({ canResetPassword, status }: LoginProps) {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    })

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault()

        post('/login', {
            onFinish: () => reset('password'),
        })
    }

    return (
        <AuthLayout title="Sign in" description="Access your tickets and organizer tools.">
            <Head title="Sign in" />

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

                <FormField label="Password" htmlFor="password" error={errors.password}>
                    <Input
                        id="password"
                        type="password"
                        name="password"
                        autoComplete="current-password"
                        required
                        value={data.password}
                        onChange={(event) => setData('password', event.target.value)}
                        invalid={Boolean(errors.password)}
                        aria-describedby={errors.password ? 'password-error' : undefined}
                    />
                </FormField>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <label className="flex min-h-11 items-center gap-2 text-sm text-muted">
                        <input
                            type="checkbox"
                            name="remember"
                            checked={data.remember}
                            onChange={(event) => setData('remember', event.target.checked)}
                            className="h-4 w-4 rounded border-control-line accent-brand-solid focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
                        />
                        Remember me
                    </label>

                    {canResetPassword && (
                        <Link href="/forgot-password" className={textLinkClassName}>
                            Forgot password?
                        </Link>
                    )}
                </div>

                <Button type="submit" disabled={processing} className="w-full">
                    {processing ? 'Signing in…' : 'Sign in'}
                </Button>
            </form>

            <p className="mt-6 text-center text-sm text-muted">
                Don&apos;t have an account?{' '}
                <Link href="/register" className={inlineLinkClassName}>
                    Create one
                </Link>
            </p>
        </AuthLayout>
    )
}
