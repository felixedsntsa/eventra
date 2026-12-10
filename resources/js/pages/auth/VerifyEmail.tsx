import { Head, useForm } from '@inertiajs/react'
import Alert from '../../components/ui/Alert'
import Button from '../../components/ui/Button'
import AuthLayout from '../../layouts/AuthLayout'

type VerifyEmailProps = {
    status?: string | null
}

const STATUS_MESSAGES: Record<string, string> = {
    'verification-link-sent': 'A new verification link has been sent to your email address.',
}

function statusMessage(status: string): string {
    return STATUS_MESSAGES[status] ?? status
}

export default function VerifyEmail({ status }: VerifyEmailProps) {
    const resend = useForm({})
    const logout = useForm({})

    return (
        <AuthLayout
            title="Verify your email"
            description="Click the link we emailed you to unlock organizer tools."
        >
            <Head title="Verify email" />

            {status && (
                <Alert tone="success" className="mb-4">
                    {statusMessage(status)}
                </Alert>
            )}

            <p className="text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                We sent a verification link to your inbox. If it did not arrive, request another one below.
            </p>

            <div className="mt-6 space-y-3">
                <Button
                    type="button"
                    className="w-full"
                    disabled={resend.processing}
                    onClick={() => resend.post('/email/verification-notification', { preserveScroll: true })}
                >
                    {resend.processing ? 'Sending…' : 'Resend verification email'}
                </Button>

                <Button
                    type="button"
                    variant="secondary"
                    className="w-full"
                    disabled={logout.processing}
                    onClick={() => logout.post('/logout')}
                >
                    Log out
                </Button>
            </div>
        </AuthLayout>
    )
}
