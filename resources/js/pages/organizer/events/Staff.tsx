import { Head, router, useForm } from '@inertiajs/react'
import { useState } from 'react'
import type { FormEvent } from 'react'
import EventContextNav from '../../../components/events/EventContextNav'
import Button from '../../../components/ui/Button'
import { cardClassName } from '../../../components/ui/Card'
import FormField from '../../../components/ui/FormField'
import Input from '../../../components/ui/Input'
import AppLayout from '../../../layouts/AppLayout'
import { pageIntroClassName } from '../../../lib/styles'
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
                <EventContextNav event={event} />

                <p className={pageIntroClassName}>
                    Assigned staff can check in tickets for this event only. They cannot see other organizer events.
                </p>

                <form onSubmit={assign} className={`${cardClassName} space-y-4`} autoComplete="off">
                    <div>
                        <h2 className="text-lg font-semibold tracking-tight">Assign staff</h2>
                        <p className="mt-1 text-sm leading-relaxed text-muted">
                            The person needs an existing Eventra account.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-end gap-3">
                        <div className="min-w-0 flex-1 basis-60">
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
                                    autoComplete="off"
                                    spellCheck={false}
                                    value={data.email}
                                    onChange={(changeEvent) => setData('email', changeEvent.target.value)}
                                    invalid={Boolean(errors.email)}
                                    aria-describedby={errors.email ? 'staff-email-error' : 'staff-email-hint'}
                                    required
                                />
                            </FormField>
                        </div>

                        <Button type="submit" disabled={processing}>
                            {processing ? 'Assigning…' : 'Assign staff'}
                        </Button>
                    </div>
                </form>

                <section className={cardClassName}>
                    <h2 className="text-lg font-semibold tracking-tight">Assigned staff</h2>

                    {staff.length === 0 ? (
                        <p className="mt-2 text-sm leading-relaxed text-muted">
                            No staff assigned yet. Only you and platform administrators can check in tickets.
                        </p>
                    ) : (
                        <ul className="mt-4 divide-y divide-line">
                            {staff.map((member) => (
                                <li
                                    key={member.id}
                                    className="flex flex-wrap items-center justify-between gap-3 py-4 first:pt-0 last:pb-0"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium break-words text-ink">{member.name}</p>
                                        <p className="text-sm break-all text-muted">{member.email}</p>
                                        <p className="mt-1 text-xs leading-relaxed text-subtle">
                                            {member.assigned_at_display
                                                ? `Assigned ${member.assigned_at_display}`
                                                : 'Assignment recorded'}
                                            {member.assigned_by_name ? ` by ${member.assigned_by_name}` : ''}
                                        </p>
                                    </div>

                                    <Button
                                        type="button"
                                        variant="destructive"
                                        disabled={removingId === member.id}
                                        onClick={() => remove(member)}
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
