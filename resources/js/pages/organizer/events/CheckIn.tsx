import { Head, Link, useForm } from '@inertiajs/react'
import { useRef } from 'react'
import type { FormEvent } from 'react'
import EventStatusBadge from '../../../components/events/EventStatusBadge'
import Alert from '../../../components/ui/Alert'
import Button from '../../../components/ui/Button'
import FormField from '../../../components/ui/FormField'
import Input from '../../../components/ui/Input'
import AppLayout from '../../../layouts/AppLayout'
import type { CheckInOutcome, CheckInResult, EventCheckInSummary } from '../../../types'

type CheckInProps = {
    event: EventCheckInSummary
    checkInResult: CheckInResult | null
}

const secondaryLinkClassName =
    'text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'

function resultTone(outcome: CheckInOutcome): 'success' | 'error' | 'info' {
    if (outcome === 'valid') {
        return 'success'
    }

    if (outcome === 'already_checked_in') {
        return 'info'
    }

    return 'error'
}

export default function CheckIn({ event, checkInResult }: CheckInProps) {
    const { data, setData, post, processing, errors, reset } = useForm({ code: '' })
    const codeInput = useRef<HTMLInputElement>(null)

    function submit(submitEvent: FormEvent<HTMLFormElement>) {
        submitEvent.preventDefault()

        post(`/organizer/events/${event.id}/check-in`, {
            preserveScroll: true,
            onSuccess: () => {
                reset()
                codeInput.current?.focus()
            },
        })
    }

    return (
        <AppLayout title="Check-in">
            <Head title={`Check-in · ${event.title}`} />

            <div className="max-w-3xl space-y-6">
                <div className="flex flex-wrap items-center gap-2">
                    <EventStatusBadge status={event.status} label={event.status_label} />
                    <span className="text-sm text-slate-500 dark:text-slate-400">{event.title}</span>
                    <Link href="/organizer/events" className={secondaryLinkClassName}>
                        Back to events
                    </Link>
                    <Link href={`/organizer/events/${event.id}/edit`} className={secondaryLinkClassName}>
                        Event settings
                    </Link>
                </div>

                <div className="grid gap-3 sm:grid-cols-3">
                    <div className="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                        <p className="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Checked in
                        </p>
                        <p className="mt-1 text-2xl font-semibold">
                            {event.checked_in_count}
                            <span className="text-base font-normal text-slate-500 dark:text-slate-400">
                                {event.capacity !== null ? ` / ${event.capacity}` : ''}
                            </span>
                        </p>
                    </div>

                    <div className="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                        <p className="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Schedule
                        </p>
                        <p className="mt-1 text-sm">{event.starts_at_display ?? 'Schedule not set'}</p>
                        {event.timezone && <p className="text-xs text-slate-500 dark:text-slate-400">{event.timezone}</p>}
                    </div>

                    <div className="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                        <p className="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Venue
                        </p>
                        <p className="mt-1 text-sm">{event.venue ?? 'Location not set'}</p>
                    </div>
                </div>

                {checkInResult && (
                    <Alert tone={resultTone(checkInResult.outcome)}>
                        <p className="text-base font-semibold">{checkInResult.label}</p>

                        {checkInResult.attendee_name && <p className="mt-1">{checkInResult.attendee_name}</p>}

                        {checkInResult.reference && (
                            <p className="mt-1 text-xs">Ticket {checkInResult.reference}</p>
                        )}

                        {checkInResult.checked_in_at_display && (
                            <p className="mt-1 text-xs">
                                {checkInResult.method_label ?? 'Check-in'} · {checkInResult.checked_in_at_display}
                            </p>
                        )}
                    </Alert>
                )}

                <form
                    onSubmit={submit}
                    className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                >
                    <div>
                        <h2 className="text-lg font-semibold">Scan or enter a ticket</h2>
                        <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
                            Use a QR scanner — it types the code for you — or enter the 10-character reference printed
                            on the ticket.
                        </p>
                    </div>

                    <FormField
                        label="Ticket code"
                        htmlFor="check-in-code"
                        error={errors.code}
                        hint="Each ticket can only be checked in once."
                    >
                        <Input
                            id="check-in-code"
                            ref={codeInput}
                            type="text"
                            name="code"
                            value={data.code}
                            onChange={(changeEvent) => setData('code', changeEvent.target.value)}
                            invalid={Boolean(errors.code)}
                            autoFocus
                            autoComplete="off"
                            spellCheck={false}
                            enterKeyHint="go"
                            placeholder="Scan QR or type e.g. ABCDEFGHJK"
                            required
                        />
                    </FormField>

                    <Button type="submit" disabled={processing}>
                        {processing ? 'Checking…' : 'Check in'}
                    </Button>
                </form>
            </div>
        </AppLayout>
    )
}
