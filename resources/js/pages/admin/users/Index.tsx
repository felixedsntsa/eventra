import { Head, Link, useForm, usePage } from '@inertiajs/react'
import { useEffect, useRef, useState } from 'react'
import type { FormEvent, KeyboardEvent } from 'react'
import AdminNav from '../../../components/admin/AdminNav'
import Badge from '../../../components/ui/Badge'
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
import type { AdminActivityEntry, AdminUserSummary, Paginated, SharedProps } from '../../../types'

type IndexProps = {
    users: Paginated<AdminUserSummary>
    filters: {
        q: string
        status: 'active' | 'suspended' | null
    }
    activity: AdminActivityEntry[]
    timezone: string
}

type FilterValues = {
    q: string
    status: 'active' | 'suspended' | ''
}

function ReinstateButton({ user }: { user: AdminUserSummary }) {
    const { post, processing } = useForm({})
    const { errors } = usePage<SharedProps>().props

    function reinstate() {
        if (!window.confirm(`Reinstate access for ${user.name}? They will be able to sign in again.`)) {
            return
        }

        post(`/admin/users/${user.id}/reinstate`, { preserveScroll: true })
    }

    return (
        <div className="space-y-2">
            <Button
                type="button"
                variant="secondary"
                disabled={processing}
                onClick={reinstate}
            >
                {processing ? 'Reinstating...' : 'Reinstate access'}
            </Button>
            {errors.user && (
                <p className="text-xs font-medium text-danger-ink" role="alert">
                    {errors.user}
                </p>
            )}
        </div>
    )
}

export default function Index({ users, filters, activity, timezone }: IndexProps) {
    const [suspendTargetId, setSuspendTargetId] = useState<number | null>(null)
    const suspendReasonRef = useRef<HTMLTextAreaElement>(null)
    const suspendTriggerRef = useRef<HTMLButtonElement>(null)
    const restoreSuspendFocusRef = useRef(false)

    const filterForm = useForm<FilterValues>({
        q: filters.q,
        status: filters.status ?? '',
    })

    const suspendForm = useForm({
        reason: '',
    })

    const hasFilters = filters.q !== '' || filters.status !== null

    useEffect(() => {
        if (suspendTargetId !== null) {
            suspendReasonRef.current?.focus()
            return
        }

        if (restoreSuspendFocusRef.current) {
            restoreSuspendFocusRef.current = false
            suspendTriggerRef.current?.focus()
        }
    }, [suspendTargetId])

    function submitFilters(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault()
        filterForm.get('/admin/users', { preserveState: true, preserveScroll: true })
    }

    function openSuspendForm(userId: number, trigger: HTMLButtonElement) {
        suspendTriggerRef.current = trigger
        restoreSuspendFocusRef.current = false
        suspendForm.reset()
        suspendForm.clearErrors()
        setSuspendTargetId(userId)
    }

    function closeSuspendForm() {
        restoreSuspendFocusRef.current = true
        setSuspendTargetId(null)
        suspendForm.reset()
        suspendForm.clearErrors()
    }

    function handleSuspendKeyDown(keyEvent: KeyboardEvent<HTMLFormElement>) {
        if (keyEvent.key === 'Escape' && !suspendForm.processing) {
            keyEvent.stopPropagation()
            closeSuspendForm()
        }
    }

    function submitSuspend(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault()

        if (suspendTargetId === null) {
            return
        }

        suspendForm.post(`/admin/users/${suspendTargetId}/suspend`, {
            preserveScroll: true,
            onSuccess: () => {
                restoreSuspendFocusRef.current = false
                setSuspendTargetId(null)
                suspendForm.reset()
            },
        })
    }

    return (
        <AppLayout title="Users">
            <Head title="Users" />

            <div className="space-y-6">
                <AdminNav />

                <p className={pageIntroClassName}>
                    Review accounts and suspend access when needed. Suspended users cannot sign in or keep an
                    active session. Every suspension and reinstatement is recorded in the activity log.
                </p>

                <form onSubmit={submitFilters} className={cardClassName} autoComplete="off">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField
                            label="Search users"
                            htmlFor="user-search"
                            error={filterForm.errors.q}
                            hint="Name or email address."
                        >
                            <Input
                                id="user-search"
                                name="q"
                                type="search"
                                value={filterForm.data.q}
                                onChange={(inputEvent) => filterForm.setData('q', inputEvent.target.value)}
                                invalid={Boolean(filterForm.errors.q)}
                                placeholder="e.g. Alice or alice@example.com"
                                aria-describedby={
                                    filterForm.errors.q ? 'user-search-error' : 'user-search-hint'
                                }
                            />
                        </FormField>

                        <FormField label="Status" htmlFor="user-status" error={filterForm.errors.status}>
                            <Select
                                id="user-status"
                                name="status"
                                value={filterForm.data.status}
                                onChange={(inputEvent) =>
                                    filterForm.setData(
                                        'status',
                                        inputEvent.target.value as 'active' | 'suspended' | '',
                                    )
                                }
                                invalid={Boolean(filterForm.errors.status)}
                                aria-describedby={
                                    filterForm.errors.status ? 'user-status-error' : undefined
                                }
                            >
                                <option value="">All accounts</option>
                                <option value="active">Active</option>
                                <option value="suspended">Suspended</option>
                            </Select>
                        </FormField>

                        <div className="flex flex-wrap items-center gap-3 sm:col-span-2">
                            <Button type="submit" disabled={filterForm.processing}>
                                {filterForm.processing ? 'Searching...' : 'Search'}
                            </Button>

                            {hasFilters && (
                                <Link href="/admin/users" className={textLinkClassName}>
                                    Clear filters
                                </Link>
                            )}
                        </div>
                    </div>
                </form>

                {users.data.length === 0 ? (
                    <EmptyState
                        title={hasFilters ? 'No matching users' : 'No users yet'}
                        description={
                            hasFilters
                                ? 'Try a different search term or clear the filters to review every account.'
                                : 'Registered accounts will appear here for review.'
                        }
                        action={
                            hasFilters ? (
                                <Link
                                    href="/admin/users"
                                    className={buttonClassName({ variant: 'secondary' })}
                                >
                                    Clear filters
                                </Link>
                            ) : undefined
                        }
                    />
                ) : (
                    <ul className="space-y-4">
                        {users.data.map((user) => (
                            <li key={user.id} className={cardClassName}>
                                <div className="flex flex-wrap items-start justify-between gap-4">
                                    <div className="min-w-0 flex-1 basis-64">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className="text-lg font-semibold tracking-tight break-words">
                                                {user.name}
                                            </h2>
                                            {user.is_self && <Badge tone="neutral">You</Badge>}
                                            {user.is_platform_admin && (
                                                <Badge tone="primary">Platform admin</Badge>
                                            )}
                                            {user.has_organizer_profile && (
                                                <Badge tone="info">Organizer</Badge>
                                            )}
                                            {!user.email_verified && (
                                                <Badge tone="warning">Unverified</Badge>
                                            )}
                                            {user.is_suspended && <Badge tone="danger">Suspended</Badge>}
                                        </div>

                                        <p className="mt-1 text-sm break-all text-muted">{user.email}</p>

                                        <p className="mt-1 text-xs text-subtle">
                                            Joined {user.created_at_display ?? 'date unavailable'}
                                        </p>

                                        {user.is_suspended && (
                                            <div className="mt-3 rounded-lg border border-danger-line bg-danger-soft p-3 text-sm text-danger-ink">
                                                <p>
                                                    <span className="font-semibold">Suspended</span>
                                                    {user.suspended_at_display
                                                        ? ` ${user.suspended_at_display}`
                                                        : ''}
                                                </p>
                                                {user.suspension_reason && (
                                                    <p className="mt-1 break-words text-xs leading-relaxed">
                                                        Reason: {user.suspension_reason}
                                                    </p>
                                                )}
                                            </div>
                                        )}

                                        {!user.can_moderate &&
                                            (user.is_self || user.is_platform_admin) && (
                                                <p className="mt-2 text-xs leading-relaxed text-subtle">
                                                    {user.is_self
                                                        ? 'You cannot suspend your own account.'
                                                        : 'Platform administrator accounts cannot be suspended.'}
                                                </p>
                                            )}
                                    </div>

                                    {user.can_moderate && (
                                        <div className="w-full sm:w-auto sm:max-w-md sm:flex-none">
                                            {user.is_suspended ? (
                                                <ReinstateButton user={user} />
                                            ) : suspendTargetId === user.id ? (
                                                <form
                                                    onSubmit={submitSuspend}
                                                    onKeyDown={handleSuspendKeyDown}
                                                    aria-label={`Suspend ${user.name}`}
                                                    className="space-y-3 rounded-lg border border-danger-line bg-danger-soft p-4"
                                                    noValidate
                                                    autoComplete="off"
                                                >
                                                    <FormField
                                                        label="Suspension reason"
                                                        htmlFor={`suspend-reason-${user.id}`}
                                                        error={suspendForm.errors.reason}
                                                        hint="Required. Recorded in the activity log."
                                                    >
                                                        <Textarea
                                                            ref={suspendReasonRef}
                                                            id={`suspend-reason-${user.id}`}
                                                            name="reason"
                                                            required
                                                            maxLength={500}
                                                            rows={3}
                                                            value={suspendForm.data.reason}
                                                            onChange={(inputEvent) =>
                                                                suspendForm.setData(
                                                                    'reason',
                                                                    inputEvent.target.value,
                                                                )
                                                            }
                                                            invalid={Boolean(suspendForm.errors.reason)}
                                                            aria-describedby={
                                                                suspendForm.errors.reason
                                                                    ? `suspend-reason-${user.id}-error`
                                                                    : `suspend-reason-${user.id}-hint`
                                                            }
                                                        />
                                                    </FormField>

                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <Button
                                                            type="submit"
                                                            variant="destructive"
                                                            disabled={suspendForm.processing}
                                                        >
                                                            {suspendForm.processing
                                                                ? 'Suspending...'
                                                                : 'Suspend account'}
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            disabled={suspendForm.processing}
                                                            onClick={closeSuspendForm}
                                                        >
                                                            Keep active
                                                        </Button>
                                                    </div>
                                                </form>
                                            ) : (
                                                <Button
                                                    ref={suspendTriggerRef}
                                                    type="button"
                                                    variant="destructive"
                                                    onClick={(clickEvent) =>
                                                        openSuspendForm(user.id, clickEvent.currentTarget)
                                                    }
                                                >
                                                    Suspend account
                                                </Button>
                                            )}
                                        </div>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                <Pagination paginator={users} />

                <section aria-labelledby="user-activity-heading" className={cardClassName}>
                    <div className="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 id="user-activity-heading" className="text-lg font-semibold tracking-tight">
                            Recent user activity
                        </h2>
                        <p className="text-xs text-subtle">Times shown in {timezone}</p>
                    </div>

                    {activity.length === 0 ? (
                        <p className="mt-3 text-sm leading-relaxed text-muted">
                            Suspensions and reinstatements will appear here with the administrator, time, and
                            reason.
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
