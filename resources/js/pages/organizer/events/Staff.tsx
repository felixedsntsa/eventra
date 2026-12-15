import { Head, Link, router, useForm } from '@inertiajs/react'
import { useState } from 'react'
import type { FormEvent } from 'react'
import EventStatusBadge from '../../../components/events/EventStatusBadge'
import Button from '../../../components/ui/Button'
import FormField from '../../../components/ui/FormField'
import Input from '../../../components/ui/Input'
import AppLayout from '../../../layouts/AppLayout'
import type { EventStaffMember, EventStatus } from '../../../types'

type StaffProps = {
    event: {
        id: number
        title: string
        status: EventStatus
        status_label: string
    }
    staff: EventStaffMember[]
}

const secondaryLinkClassName =
    'text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'

export default function Staff({ event, staff }: StaffProps) {
    const { data, setData, post, processing, errors, reset } = useForm({ email: '' })
    const [removingId, setRemovingId] = useState<number | null>(null)

    function assign(submitEvent: FormEvent<HTMLFormElement>) {
        submitEvent.preventDefault()

        post(`/organizer/events/${event.id}/staff`, {
            preserveScroll: true,
            onSuccess: () => reset(),
        })
    }

    function remove(member: EventStaffMember) {
        if (!window.confirm(`Remove ${member.name} from this event's staff?`)) {
            return
        }

        setRemovingId(member.id)

        router.delete(`/organizer/events/${event.id}/staff/${member.id}`, {
            preserveScroll: true,
            onFinish: () => setRemovingId(null),
        })
    }

    return (
        <AppLayout title="Event staff">
            <Head title={`Staff · ${event.title}`} />

            <div className="max-w-3xl space-y-6">
                <div className="flex flex-wrap items-center gap-2">
                    <EventStatusBadge status={event.status} label={event.status_label} />
                    <span className="text-sm text-slate-500 dark:text-slate-400">{event.title}</span>
                    <Link href={`/organizer/events/${event.id}/edit`} className={secondaryLinkClassName}>
                        Back to event
                    </Link>
                    <Link href={`/organizer/events/${event.id}/check-in`} className={secondaryLinkClassName}>
                        Open check-in
                    </Link>
                </div>

                <p className="max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                    Assigned staff can check in tickets for this event only. They cannot see other organizer events.
                </p>

                <form
                    onSubmit={assign}
                    className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                >
                    <div>
                        <h2 className="text-lg font-semibold">Assign staff</h2>
                        <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
                            The person needs an existing Eventra account.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-end gap-3">
                        <div className="min-w-0 flex-1">
                            <FormField
                                label="Account email"
                                htmlFor="staff-email"
                                error={errors.email}
                                hint="They will use this account to scan tickets."
                            >
                                <Input
                                    id="staff-email"
                                    type="email"
                                    name="email"
                                    autoComplete="email"
                                    value={data.email}
                                    onChange={(changeEvent) => setData('email', changeEvent.target.value)}
                                    invalid={Boolean(errors.email)}
                                    required
                                />
                            </FormField>
                        </div>

                        <Button type="submit" disabled={processing}>
                            {processing ? 'Assigning…' : 'Assign staff'}
                        </Button>
                    </div>
                </form>

                <section className="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="text-lg font-semibold">Assigned staff</h2>

                    {staff.length === 0 ? (
                        <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
                            No staff assigned yet. Only you and platform administrators can check in tickets.
                        </p>
                    ) : (
                        <ul className="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
                            {staff.map((member) => (
                                <li
                                    key={member.id}
                                    className="flex flex-wrap items-center justify-between gap-3 py-4 first:pt-0 last:pb-0"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium">{member.name}</p>
                                        <p className="text-sm text-slate-600 dark:text-slate-400">{member.email}</p>
                                        <p className="mt-1 text-xs text-slate-500 dark:text-slate-500">
                                            {member.assigned_at_display
                                                ? `Assigned ${member.assigned_at_display}`
                                                : 'Assignment recorded'}
                                            {member.assigned_by_name ? ` by ${member.assigned_by_name}` : ''}
                                        </p>
                                    </div>

                                    <Button
                                        type="button"
                                        variant="secondary"
                                        disabled={removingId === member.id}
                                        onClick={() => remove(member)}
                                        className="border-red-300 text-red-700 hover:bg-red-50 dark:border-red-900 dark:text-red-300 dark:hover:bg-red-950"
                                    >
                                        {removingId === member.id ? 'Removing…' : 'Remove'}
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </AppLayout>
    )
}
