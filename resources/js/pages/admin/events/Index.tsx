import { Head, Link, useForm } from '@inertiajs/react'
import { useEffect, useRef, useState } from 'react'
import type { FormEvent, KeyboardEvent } from 'react'
import AdminNav from '../../../components/admin/AdminNav'
import EventStatusBadge from '../../../components/events/EventStatusBadge'
import Button from '../../../components/ui/Button'
import { buttonClassName } from '../../../components/ui/Button'
import { cardClassName } from '../../../components/ui/Card'
import EmptyState from '../../../components/ui/EmptyState'
import FormField from '../../../components/ui/FormField'
import Input from '../../../components/ui/Input'
import Pagination from '../../../components/ui/Pagination'
import Select from '../../../components/ui/Select'
import Textarea from '../../../components/ui/Textarea'
import AppLayout from '../../../layouts/AppLayout'
import { pageIntroClassName, textLinkClassName } from '../../../lib/styles'
import type { AdminActivityEntry, AdminEventSummary, EventStatus, Paginated } from '../../../types'

type IndexProps = {
    events: Paginated<AdminEventSummary>
    filters: {
        q: string
        status: EventStatus | null
    }
    activity: AdminActivityEntry[]
    timezone: string
}

type FilterValues = {
    q: string
    status: EventStatus | ''
}

export default function Index({ events, filters, activity, timezone }: IndexProps) {
    const [cancelTargetId, setCancelTargetId] = useState<number | null>(null)
    const cancelReasonRef = useRef<HTMLTextAreaElement>(null)
    const cancelTriggerRef = useRef<HTMLButtonElement>(null)
    const restoreCancelFocusRef = useRef(false)

    const filterForm = useForm<FilterValues>({
        q: filters.q,
        status: filters.status ?? '',
    })

    const cancelForm = useForm({
        reason: '',
    })

    const hasFilters = filters.q !== '' || filters.status !== null

    useEffect(() => {
        if (cancelTargetId !== null) {
            cancelReasonRef.current?.focus()
            return
        }

        if (restoreCancelFocusRef.current) {
            restoreCancelFocusRef.current = false
            cancelTriggerRef.current?.focus()
        }
    }, [cancelTargetId])

    function submitFilters(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault()
        filterForm.get('/admin/events', { preserveState: true, preserveScroll: true })
    }

    function openCancelForm(eventId: number, trigger: HTMLButtonElement) {
        cancelTriggerRef.current = trigger
        restoreCancelFocusRef.current = false
        cancelForm.reset()
        cancelForm.clearErrors()
        setCancelTargetId(eventId)
    }

    function closeCancelForm() {
        restoreCancelFocusRef.current = true
        setCancelTargetId(null)
        cancelForm.reset()
        cancelForm.clearErrors()
    }

    function handleCancelKeyDown(keyEvent: KeyboardEvent<HTMLFormElement>) {
        if (keyEvent.key === 'Escape' && !cancelForm.processing) {
            keyEvent.stopPropagation()
            closeCancelForm()
        }
    }

    function submitCancel(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault()

        if (cancelTargetId === null) {
            return
        }

        cancelForm.post(`/admin/events/${cancelTargetId}/cancel`, {
            preserveScroll: true,
            onSuccess: () => {
                restoreCancelFocusRef.current = false
                setCancelTargetId(null)
                cancelForm.reset()
            },
        })
    }

    return (
        <AppLayout title="Events">
            <Head title="Events" />

            <div className="space-y-6">
                <AdminNav />

                <p className={pageIntroClassName}>
                    Review platform events and cancel drafts or published listings that break platform rules.
                    Each cancellation requires a reason and is recorded in the activity log.
                </p>

                <form onSubmit={submitFilters} className={cardClassName} autoComplete="off">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField
                            label="Search events"
                            htmlFor="event-search"
                            error={filterForm.errors.q}
                            hint="Title, slug, or organizer name or email."
                        >
                            <Input
                                id="event-search"
                                name="q"
                                type="search"
                                value={filterForm.data.q}
                                onChange={(inputEvent) => filterForm.setData('q', inputEvent.target.value)}
                                invalid={Boolean(filterForm.errors.q)}
                                placeholder="e.g. Workshop or organizer@example.com"
                                aria-describedby={
                                    filterForm.errors.q ? 'event-search-error' : 'event-search-hint'
                                }
                            />
                        </FormField>

                        <FormField
                            label="Status"
                            htmlFor="event-status"
                            error={filterForm.errors.status}
                        >
                            <Select
                                id="event-status"
                                name="status"
                                value={filterForm.data.status}
                                onChange={(inputEvent) =>
                                    filterForm.setData('status', inputEvent.target.value as EventStatus | '')
                                }
                                invalid={Boolean(filterForm.errors.status)}
                                aria-describedby={
                                    filterForm.errors.status ? 'event-status-error' : undefined
                                }
                            >
                                <option value="">All statuses</option>
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                                <option value="cancelled">Cancelled</option>
                                <option value="completed">Completed</option>
                            </Select>
                        </FormField>

                        <div className="flex flex-wrap items-center gap-3 sm:col-span-2">
                            <Button type="submit" disabled={filterForm.processing}>
                                {filterForm.processing ? 'Searching...' : 'Search'}
                            </Button>

                            {hasFilters && (
                                <Link href="/admin/events" className={textLinkClassName}>
                                    Clear filters
                                </Link>
                            )}
                        </div>
                    </div>
                </form>

                {events.data.length === 0 ? (
                    <EmptyState
                        title={hasFilters ? 'No matching events' : 'No events yet'}
                        description={
                            hasFilters
                                ? 'Try a different search term or clear the filters to review every event.'
                                : 'Organizer events will appear here for review once they are created.'
                        }
                        action={
                            hasFilters ? (
                                <Link
                                    href="/admin/events"
                                    className={buttonClassName({ variant: 'secondary' })}
                                >
                                    Clear filters
                                </Link>
                            ) : undefined
                        }
                    />
                ) : (
                    <ul className="space-y-4">
                        {events.data.map((event) => (
                            <li key={event.id} className={cardClassName}>
                                <div className="flex flex-wrap items-start justify-between gap-4">
                                    <div className="min-w-0 flex-1 basis-64">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className="text-lg font-semibold tracking-tight break-words">
                                                {event.title}
                                            </h2>
                                            <EventStatusBadge
                                                status={event.status}
                                                label={event.status_label}
                                            />
                                        </div>

                                        <p className="mt-1 font-mono text-xs break-all text-subtle">
                                            {event.slug}
                                        </p>

                                        <p className="mt-2 text-sm text-muted">
                                            {event.starts_at_display ?? 'Schedule not set'}
                                            {event.starts_at_display && event.timezone
                                                ? ` - ${event.timezone}`
                                                : ''}
                                        </p>

                                        <p className="mt-1 text-xs leading-relaxed text-subtle">
                                            {event.event_type_label}
                                            {' - '}Organizer:{' '}
                                            {event.organizer_name ?? 'Unknown organizer'}
                                            {event.organizer_email ? ` (${event.organizer_email})` : ''}
                                        </p>

                                        <p className="mt-1 text-xs text-subtle tabular-nums">
                                            {event.confirmed_registrations_count} confirmed of{' '}
                                            {event.registrations_count}{' '}
                                            {event.registrations_count === 1
                                                ? 'registration'
                                                : 'registrations'}
                                        </p>
                                    </div>

                                    {event.can_cancel && (
                                        <div className="w-full sm:w-auto sm:max-w-md sm:flex-none">
                                            {cancelTargetId === event.id ? (
                                                <form
                                                    onSubmit={submitCancel}
                                                    onKeyDown={handleCancelKeyDown}
                                                    aria-label={`Cancel ${event.title}`}
                                                    className="space-y-3 rounded-lg border border-danger-line bg-danger-soft p-4"
                                                    noValidate
                                                    autoComplete="off"
                                                >
                                                    <FormField
                                                        label="Cancellation reason"
                                                        htmlFor={`cancel-reason-${event.id}`}
                                                        error={cancelForm.errors.reason}
                                                        hint="Required. Recorded in the activity log."
                                                    >
                                                        <Textarea
                                                            ref={cancelReasonRef}
                                                            id={`cancel-reason-${event.id}`}
                                                            name="reason"
                                                            required
                                                            maxLength={500}
                                                            rows={3}
                                                            value={cancelForm.data.reason}
                                                            onChange={(inputEvent) =>
                                                                cancelForm.setData(
                                                                    'reason',
                                                                    inputEvent.target.value,
                                                                )
                                                            }
                                                            invalid={Boolean(cancelForm.errors.reason)}
                                                            aria-describedby={
                                                                cancelForm.errors.reason
                                                                    ? `cancel-reason-${event.id}-error`
                                                                    : `cancel-reason-${event.id}-hint`
                                                            }
                                                        />
                                                    </FormField>

                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <Button
                                                            type="submit"
                                                            variant="destructive"
                                                            disabled={cancelForm.processing}
                                                        >
                                                            {cancelForm.processing
                                                                ? 'Cancelling...'
                                                                : 'Cancel event'}
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            disabled={cancelForm.processing}
                                                            onClick={closeCancelForm}
                                                        >
                                                            Keep event
                                                        </Button>
                                                    </div>
                                                </form>
                                            ) : (
                                                <Button
                                                    ref={cancelTriggerRef}
                                                    type="button"
                                                    variant="destructive"
                                                    onClick={(clickEvent) =>
                                                        openCancelForm(event.id, clickEvent.currentTarget)
                                                    }
                                                >
                                                    Cancel event
                                                </Button>
                                            )}
                                        </div>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                <Pagination paginator={events} />

                <section aria-labelledby="event-activity-heading" className={cardClassName}>
                    <div className="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 id="event-activity-heading" className="text-lg font-semibold tracking-tight">
                            Recent cancellation activity
                        </h2>
                        <p className="text-xs text-subtle">Times shown in {timezone}</p>
                    </div>

                    {activity.length === 0 ? (
                        <p className="mt-3 text-sm leading-relaxed text-muted">
                            Event cancellations will appear here with the actor, time, and reason.
                        </p>
                    ) : (
                        <ul className="mt-4 divide-y divide-line">
                            {activity.map((entry) => (
                                <li
                                    key={entry.id}
                                    className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-2 py-3 first:pt-0 last:pb-0"
                                >
                                    <div className="min-w-0">
                                        <p className="text-sm break-words text-ink-soft">
                                            <span className="font-medium text-ink">
                                                {entry.actor_name}
                                            </span>{' '}
                                            {entry.action_label.toLowerCase()}{' '}
                                            <span className="font-medium text-ink">
                                                {entry.subject_label}
                                            </span>
                                        </p>
                                        {entry.detail && (
                                            <p className="mt-1 text-xs leading-relaxed break-words text-subtle">
                                                Reason: {entry.detail}
                                            </p>
                                        )}
                                    </div>
                                    <p className="text-xs text-subtle tabular-nums">
                                        {entry.created_at_display ?? 'Time unavailable'}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </AppLayout>
    )
}
