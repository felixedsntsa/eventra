import { Head, useForm } from '@inertiajs/react'
import { useRef } from 'react'
import type { FormEvent } from 'react'
import EventContextNav from '../../../components/events/EventContextNav'
import Alert from '../../../components/ui/Alert'
import Button from '../../../components/ui/Button'
import Card, { cardClassName } from '../../../components/ui/Card'
import FormField from '../../../components/ui/FormField'
import Input from '../../../components/ui/Input'
import AppLayout from '../../../layouts/AppLayout'
import { isFinePointer } from '../../../lib/focus'
import type { CheckInOutcome, CheckInResult, EventCheckInSummary } from '../../../types'

type CheckInProps = {
    event: EventCheckInSummary
    checkInResult: CheckInResult | null
}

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
                <EventContextNav event={event} />

                <div className="grid gap-4 sm:grid-cols-3">
                    <Card>
                        <p className="text-xs font-medium text-subtle">Checked in</p>
                        <p className="mt-1 text-2xl font-semibold tracking-tight tabular-nums">
                            {event.checked_in_count}
                            <span className="text-base font-normal text-muted">
                                {event.capacity !== null ? ` / ${event.capacity}` : ''}
                            </span>
                        </p>
                    </Card>

                    <Card>
                        <p className="text-xs font-medium text-subtle">Schedule</p>
                        <p className="mt-1 text-sm font-medium text-ink">
                            {event.starts_at_display ?? 'Schedule not set'}
                        </p>
                        {event.timezone && <p className="mt-0.5 text-xs text-subtle">{event.timezone}</p>}
                    </Card>

                    <Card>
                        <p className="text-xs font-medium text-subtle">Venue</p>
                        <p className="mt-1 text-sm font-medium break-words text-ink">
                            {event.venue ?? 'Location not set'}
                        </p>
                    </Card>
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

                <form onSubmit={submit} className={`${cardClassName} space-y-4`} autoComplete="off">
                    <div>
                        <h2 className="text-lg font-semibold tracking-tight">Scan or enter a ticket</h2>
                        <p className="mt-1 text-sm leading-relaxed text-muted">
                            Use a QR scanner (it types the code for you) or enter the 10-character reference printed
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
                            autoFocus={isFinePointer()}
                            autoComplete="off"
                            spellCheck={false}
                            enterKeyHint="go"
                            placeholder="Scan QR or type e.g. ABCDEFGHJK"
                            aria-describedby={errors.code ? 'check-in-code-error' : 'check-in-code-hint'}
                            required
                        />
                    </FormField>

                    <Button type="submit" disabled={processing} className="w-full sm:w-auto">
                        {processing ? 'Checking…' : 'Check in'}
                    </Button>
                </form>
            </div>
        </AppLayout>
    )
}
