import { Head, Link, useForm } from '@inertiajs/react'
import type { FormEvent } from 'react'
import EventContextNav from '../../../components/events/EventContextNav'
import Badge from '../../../components/ui/Badge'
import type { BadgeTone } from '../../../components/ui/Badge'
import Button, { buttonClassName } from '../../../components/ui/Button'
import { cardClassName } from '../../../components/ui/Card'
import EmptyState from '../../../components/ui/EmptyState'
import FormField from '../../../components/ui/FormField'
import Input from '../../../components/ui/Input'
import Pagination from '../../../components/ui/Pagination'
import AppLayout from '../../../layouts/AppLayout'
import { pageIntroClassName, textLinkClassName } from '../../../lib/styles'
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

const participantTones: Record<ParticipantRegistrationStatus, BadgeTone> = {
    confirmed: 'success',
    cancelled: 'danger',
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
                <EventContextNav event={event} />

                <p className={pageIntroClassName}>
                    Search participants by name or email. Registration and check-in times use the event timezone
                    {event.timezone ? ` (${event.timezone})` : ''}.
                </p>

                <form onSubmit={submit} className={cardClassName} autoComplete="off">
                    <div className="flex flex-wrap items-end gap-3">
                        <div className="min-w-0 flex-1 basis-60">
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
                                    aria-describedby={
                                        errors.q ? 'participant-search-error' : 'participant-search-hint'
                                    }
                                />
                            </FormField>
                        </div>

                        <Button type="submit" disabled={processing}>
                            {processing ? 'Searching…' : 'Search'}
                        </Button>

                        <a href={exportUrl} className={buttonClassName({ variant: 'secondary' })}>
                            Export CSV
                        </a>

                        {hasSearch && (
                            <Link href={listUrl} className={textLinkClassName}>
                                Clear search
                            </Link>
                        )}
                    </div>
                </form>

                <section aria-labelledby="participants-heading" className={cardClassName}>
                    <div className="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 id="participants-heading" className="text-lg font-semibold tracking-tight">
                            Participant list
                        </h2>
                        {participants.total > 0 && (
                            <p className="text-sm text-muted tabular-nums">
                                {participants.total} {participants.total === 1 ? 'registration' : 'registrations'}
                            </p>
                        )}
                    </div>

                    {participants.data.length === 0 ? (
                        <EmptyState
                            headingLevel="h3"
                            className="mt-4"
                            title={hasSearch ? 'No matching participants' : 'No participants yet'}
                            description={
                                hasSearch
                                    ? `No participant matches “${filters.q}”. Try another name or email.`
                                    : 'Attendees who register for this event will appear here.'
                            }
                            action={
                                hasSearch ? (
                                    <Link href={listUrl} className={buttonClassName({ variant: 'secondary' })}>
                                        Clear search
                                    </Link>
                                ) : undefined
                            }
                        />
                    ) : (
                        <ul className="mt-4 divide-y divide-line">
                            {participants.data.map((participant) => (
                                <li
                                    key={participant.id}
                                    className="flex flex-wrap items-start justify-between gap-3 py-4 first:pt-0 last:pb-0"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium break-words text-ink">{participant.name}</p>
                                        <p className="text-sm break-all text-muted">{participant.email}</p>
                                        <p className="mt-1 text-xs leading-relaxed text-subtle">
                                            Registered {participant.registered_at_display ?? 'date unavailable'}
                                            {participant.ticket_reference
                                                ? ` · Ticket ${participant.ticket_reference}`
                                                : ''}
                                            {participant.ticket_status_label
                                                ? ` · ${participant.ticket_status_label}`
                                                : ''}
                                        </p>
                                        {participant.checked_in_at_display && (
                                            <p className="mt-1 text-xs leading-relaxed text-subtle">
                                                Checked in {participant.checked_in_at_display}
                                            </p>
                                        )}
                                    </div>

                                    <Badge tone={participantTones[participant.registration_status]}>
                                        {participant.registration_status_label}
                                    </Badge>
                                </li>
                            ))}
                        </ul>
                    )}

                    {participants.total > 0 && (
                        <div className="mt-5">
                            <Pagination paginator={participants} />
                        </div>
                    )}
                </section>
            </div>
        </AppLayout>
    )
}
