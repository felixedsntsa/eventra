import { Head, Link, useForm } from '@inertiajs/react'
import type { FormEvent } from 'react'
import EventStatusBadge from '../../../components/events/EventStatusBadge'
import Button from '../../../components/ui/Button'
import FormField from '../../../components/ui/FormField'
import Input from '../../../components/ui/Input'
import AppLayout from '../../../layouts/AppLayout'
import { cn } from '../../../lib/cn'
import type { EventParticipant, EventStatus, Paginated, ParticipantRegistrationStatus } from '../../../types'

type ParticipantsProps = {
    event: {
        id: number
        title: string
        status: EventStatus
        status_label: string
        timezone: string | null
    }
    filters: {
        q: string
    }
    participants: Paginated<EventParticipant>
}

const secondaryLinkClassName =
    'inline-flex min-h-11 items-center text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'

const secondaryButtonClassName =
    'inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800'

const participantStatusStyles: Record<ParticipantRegistrationStatus, string> = {
    confirmed: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
    cancelled: 'bg-red-50 text-red-700 dark:bg-red-950 dark:text-red-300',
}

export default function Participants({ event, filters, participants }: ParticipantsProps) {
    const { data, setData, get, processing, errors } = useForm({ q: filters.q })
    const hasSearch = filters.q !== ''
    const listUrl = `/organizer/events/${event.id}/participants`
    const exportUrl = hasSearch ? `${listUrl}/export?q=${encodeURIComponent(filters.q)}` : `${listUrl}/export`

    function submit(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault()

        get(listUrl, { preserveState: true, preserveScroll: true })
    }

    return (
        <AppLayout title="Participants">
            <Head title={`Participants · ${event.title}`} />

            <div className="max-w-4xl space-y-6">
                <div className="flex flex-wrap items-center gap-2">
                    <EventStatusBadge status={event.status} label={event.status_label} />
                    <span className="text-sm text-slate-500 dark:text-slate-400">{event.title}</span>
                    <Link href={`/organizer/events/${event.id}/edit`} className={secondaryLinkClassName}>
                        Event settings
                    </Link>
                    <Link href="/organizer/events" className={secondaryLinkClassName}>
                        All events
                    </Link>
                </div>

                <p className="max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                    Search participants by name or email. Registration and check-in times use the event timezone
                    {event.timezone ? ` (${event.timezone})` : ''}.
                </p>

                <form
                    onSubmit={submit}
                    className="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                >
                    <div className="flex flex-wrap items-end gap-3">
                        <div className="min-w-0 flex-1">
                            <FormField
                                label="Search participants"
                                htmlFor="participant-search"
                                error={errors.q}
                                hint="Name or email."
                            >
                                <Input
                                    id="participant-search"
                                    name="q"
                                    type="search"
                                    value={data.q}
                                    onChange={(changeEvent) => setData('q', changeEvent.target.value)}
                                    invalid={Boolean(errors.q)}
                                    placeholder="e.g. Alice or alice@example.com"
                                />
                            </FormField>
                        </div>

                        <Button type="submit" disabled={processing} className="min-h-11">
                            {processing ? 'Searching…' : 'Search'}
                        </Button>

                        <a href={exportUrl} className={secondaryButtonClassName}>
                            Export CSV
                        </a>

                        {hasSearch && (
                            <Link href={listUrl} className={secondaryLinkClassName}>
                                Clear search
                            </Link>
                        )}
                    </div>
                </form>

                <section
                    aria-labelledby="participants-heading"
                    className="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                >
                    <div className="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 id="participants-heading" className="text-lg font-semibold">
                            Participant list
                        </h2>
                        {participants.total > 0 && (
                            <p className="text-sm text-slate-600 dark:text-slate-400">
                                {participants.total} {participants.total === 1 ? 'registration' : 'registrations'}
                            </p>
                        )}
                    </div>

                    {participants.data.length === 0 ? (
                        <div className="mt-4 rounded-xl border border-dashed border-slate-300 p-8 text-center dark:border-slate-700">
                            <h3 className="font-semibold">
                                {hasSearch ? 'No matching participants' : 'No participants yet'}
                            </h3>
                            <p className="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                                {hasSearch
                                    ? `No participant matches “${filters.q}”. Try another name or email.`
                                    : 'Attendees who register for this event will appear here.'}
                            </p>
                            {hasSearch && (
                                <Link href={listUrl} className={`${secondaryButtonClassName} mt-4`}>
                                    Clear search
                                </Link>
                            )}
                        </div>
                    ) : (
                        <ul className="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
                            {participants.data.map((participant) => (
                                <li
                                    key={participant.id}
                                    className="flex flex-wrap items-start justify-between gap-3 py-4 first:pt-0 last:pb-0"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium break-words">{participant.name}</p>
                                        <p className="text-sm break-all text-slate-600 dark:text-slate-400">
                                            {participant.email}
                                        </p>
                                        <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                            Registered {participant.registered_at_display ?? 'date unavailable'}
                                            {participant.ticket_reference
                                                ? ` · Ticket ${participant.ticket_reference}`
                                                : ''}
                                            {participant.ticket_status_label
                                                ? ` · ${participant.ticket_status_label}`
                                                : ''}
                                        </p>
                                        {participant.checked_in_at_display && (
                                            <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                                Checked in {participant.checked_in_at_display}
                                            </p>
                                        )}
                                    </div>

                                    <span
                                        className={cn(
                                            'inline-flex shrink-0 rounded-md px-2 py-0.5 text-xs font-semibold',
                                            participantStatusStyles[participant.registration_status],
                                        )}
                                    >
                                        {participant.registration_status_label}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}

                    {participants.total > 0 && (
                        <div className="mt-5 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-600 dark:text-slate-400">
                            <span>
                                Showing {participants.from ?? 0}–{participants.to ?? 0} of {participants.total}
                            </span>

                            <div className="flex items-center gap-2">
                                {participants.prev_page_url && (
                                    <Link
                                        href={participants.prev_page_url}
                                        preserveScroll
                                        className={secondaryButtonClassName}
                                    >
                                        Previous
                                    </Link>
                                )}
                                {participants.next_page_url && (
                                    <Link
                                        href={participants.next_page_url}
                                        preserveScroll
                                        className={secondaryButtonClassName}
                                    >
                                        Next
                                    </Link>
                                )}
                            </div>
                        </div>
                    )}
                </section>
            </div>
        </AppLayout>
    )
}
