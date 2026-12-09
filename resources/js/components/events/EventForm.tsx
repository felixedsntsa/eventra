import { Link, useForm } from '@inertiajs/react'
import type { FormEvent } from 'react'
import Button from '../ui/Button'
import FormField from '../ui/FormField'
import Input from '../ui/Input'
import Select from '../ui/Select'
import Textarea from '../ui/Textarea'
import type { CategoryOption, EventFormData, EventType } from '../../types'

const FALLBACK_TIMEZONES = [
    'UTC',
    'Asia/Jakarta',
    'Asia/Makassar',
    'Asia/Jayapura',
    'Asia/Singapore',
    'Asia/Kuala_Lumpur',
    'Asia/Bangkok',
    'Asia/Manila',
    'Asia/Tokyo',
    'Asia/Shanghai',
    'Asia/Hong_Kong',
    'Australia/Sydney',
    'Europe/London',
    'America/New_York',
    'America/Los_Angeles',
]

let cachedTimezones: string[] | null = null

function getTimezones(): string[] {
    if (cachedTimezones !== null) {
        return cachedTimezones
    }

    const intlWithSupportedValues = Intl as unknown as {
        supportedValuesOf?: (key: string) => string[]
    }

    try {
        cachedTimezones = intlWithSupportedValues.supportedValuesOf?.('timeZone') ?? FALLBACK_TIMEZONES
    } catch {
        cachedTimezones = FALLBACK_TIMEZONES
    }

    if (!cachedTimezones.includes('UTC')) {
        cachedTimezones = ['UTC', ...cachedTimezones]
    }

    return cachedTimezones
}

function browserTimezone(): string {
    try {
        return Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC'
    } catch {
        return 'UTC'
    }
}

type EventFormValues = {
    title: string
    slug: string
    summary: string
    description: string
    category_id: string
    event_type: EventType
    venue_name: string
    venue_address: string
    online_url: string
    starts_at: string
    ends_at: string
    timezone: string
    registration_opens_at: string
    registration_closes_at: string
    capacity: string
}

function initialValues(event?: EventFormData): EventFormValues {
    return {
        title: event?.title ?? '',
        slug: event?.slug ?? '',
        summary: event?.summary ?? '',
        description: event?.description ?? '',
        category_id: event?.category_id ? String(event.category_id) : '',
        event_type: event?.event_type ?? 'in_person',
        venue_name: event?.venue_name ?? '',
        venue_address: event?.venue_address ?? '',
        online_url: event?.online_url ?? '',
        starts_at: event?.starts_at_local ?? '',
        ends_at: event?.ends_at_local ?? '',
        timezone: event?.timezone ?? browserTimezone(),
        registration_opens_at: event?.registration_opens_at_local ?? '',
        registration_closes_at: event?.registration_closes_at_local ?? '',
        capacity: event?.capacity ? String(event.capacity) : '',
    }
}

type EventFormProps = {
    categories: CategoryOption[]
    event?: EventFormData
    submitLabel?: string
}

export default function EventForm({ categories, event, submitLabel = 'Save draft' }: EventFormProps) {
    const { data, setData, post, put, processing, errors } = useForm<EventFormValues>(initialValues(event))

    const timezones = getTimezones()
    const timezoneChoices = timezones.includes(data.timezone) ? timezones : [data.timezone, ...timezones]

    function submit(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault()

        if (event) {
            put(`/organizer/events/${event.id}`, { preserveScroll: true })
        } else {
            post('/organizer/events', { preserveScroll: true })
        }
    }

    return (
        <form onSubmit={submit} className="space-y-8" noValidate>
            <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <div>
                    <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">Basics</h2>
                    <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Only a title is required to save a draft.
                    </p>
                </div>

                <FormField label="Title" htmlFor="title" error={errors.title}>
                    <Input
                        id="title"
                        name="title"
                        required
                        autoFocus
                        value={data.title}
                        onChange={(inputEvent) => setData('title', inputEvent.target.value)}
                        invalid={Boolean(errors.title)}
                        aria-describedby={errors.title ? 'title-error' : undefined}
                    />
                </FormField>

                <FormField
                    label="Slug"
                    htmlFor="slug"
                    error={errors.slug}
                    hint="Leave blank to generate a URL slug from the title."
                >
                    <Input
                        id="slug"
                        name="slug"
                        value={data.slug}
                        onChange={(inputEvent) => setData('slug', inputEvent.target.value)}
                        invalid={Boolean(errors.slug)}
                        aria-describedby={errors.slug ? 'slug-error' : 'slug-hint'}
                    />
                </FormField>

                <FormField label="Summary" htmlFor="summary" error={errors.summary}>
                    <Input
                        id="summary"
                        name="summary"
                        maxLength={300}
                        value={data.summary}
                        onChange={(inputEvent) => setData('summary', inputEvent.target.value)}
                        invalid={Boolean(errors.summary)}
                        aria-describedby={errors.summary ? 'summary-error' : undefined}
                    />
                </FormField>

                <FormField label="Description" htmlFor="description" error={errors.description}>
                    <Textarea
                        id="description"
                        name="description"
                        rows={6}
                        value={data.description}
                        onChange={(inputEvent) => setData('description', inputEvent.target.value)}
                        invalid={Boolean(errors.description)}
                        aria-describedby={errors.description ? 'description-error' : undefined}
                    />
                </FormField>

                <FormField label="Category" htmlFor="category_id" error={errors.category_id}>
                    <Select
                        id="category_id"
                        name="category_id"
                        value={data.category_id}
                        onChange={(inputEvent) => setData('category_id', inputEvent.target.value)}
                        invalid={Boolean(errors.category_id)}
                        aria-describedby={errors.category_id ? 'category_id-error' : undefined}
                    >
                        <option value="">No category</option>
                        {categories.map((category) => (
                            <option key={category.id} value={category.id}>
                                {category.name}
                            </option>
                        ))}
                    </Select>
                </FormField>
            </section>

            <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <div>
                    <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">Schedule</h2>
                    <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Times are entered in the event timezone and stored in UTC.
                    </p>
                </div>

                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField label="Starts at" htmlFor="starts_at" error={errors.starts_at}>
                        <Input
                            id="starts_at"
                            name="starts_at"
                            type="datetime-local"
                            value={data.starts_at}
                            onChange={(inputEvent) => setData('starts_at', inputEvent.target.value)}
                            invalid={Boolean(errors.starts_at)}
                            aria-describedby={errors.starts_at ? 'starts_at-error' : undefined}
                        />
                    </FormField>

                    <FormField label="Ends at" htmlFor="ends_at" error={errors.ends_at}>
                        <Input
                            id="ends_at"
                            name="ends_at"
                            type="datetime-local"
                            value={data.ends_at}
                            onChange={(inputEvent) => setData('ends_at', inputEvent.target.value)}
                            invalid={Boolean(errors.ends_at)}
                            aria-describedby={errors.ends_at ? 'ends_at-error' : undefined}
                        />
                    </FormField>
                </div>

                <FormField label="Timezone" htmlFor="timezone" error={errors.timezone}>
                    <Select
                        id="timezone"
                        name="timezone"
                        value={data.timezone}
                        onChange={(inputEvent) => setData('timezone', inputEvent.target.value)}
                        invalid={Boolean(errors.timezone)}
                        aria-describedby={errors.timezone ? 'timezone-error' : undefined}
                    >
                        {timezoneChoices.map((timezone) => (
                            <option key={timezone} value={timezone}>
                                {timezone}
                            </option>
                        ))}
                    </Select>
                </FormField>
            </section>

            <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <div>
                    <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">Registration</h2>
                    <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Required before the event can be published.
                    </p>
                </div>

                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField
                        label="Registration opens"
                        htmlFor="registration_opens_at"
                        error={errors.registration_opens_at}
                    >
                        <Input
                            id="registration_opens_at"
                            name="registration_opens_at"
                            type="datetime-local"
                            value={data.registration_opens_at}
                            onChange={(inputEvent) => setData('registration_opens_at', inputEvent.target.value)}
                            invalid={Boolean(errors.registration_opens_at)}
                            aria-describedby={
                                errors.registration_opens_at ? 'registration_opens_at-error' : undefined
                            }
                        />
                    </FormField>

                    <FormField
                        label="Registration closes"
                        htmlFor="registration_closes_at"
                        error={errors.registration_closes_at}
                    >
                        <Input
                            id="registration_closes_at"
                            name="registration_closes_at"
                            type="datetime-local"
                            value={data.registration_closes_at}
                            onChange={(inputEvent) => setData('registration_closes_at', inputEvent.target.value)}
                            invalid={Boolean(errors.registration_closes_at)}
                            aria-describedby={
                                errors.registration_closes_at ? 'registration_closes_at-error' : undefined
                            }
                        />
                    </FormField>
                </div>

                <FormField label="Capacity" htmlFor="capacity" error={errors.capacity}>
                    <Input
                        id="capacity"
                        name="capacity"
                        type="number"
                        min={1}
                        max={1000000}
                        inputMode="numeric"
                        value={data.capacity}
                        onChange={(inputEvent) => setData('capacity', inputEvent.target.value)}
                        invalid={Boolean(errors.capacity)}
                        aria-describedby={errors.capacity ? 'capacity-error' : undefined}
                    />
                </FormField>
            </section>

            <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <div>
                    <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">Location</h2>
                    <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        In-person events need a venue. Online events need a joining URL.
                    </p>
                </div>

                <FormField label="Event type" htmlFor="event_type" error={errors.event_type}>
                    <Select
                        id="event_type"
                        name="event_type"
                        value={data.event_type}
                        onChange={(inputEvent) => setData('event_type', inputEvent.target.value as EventType)}
                        invalid={Boolean(errors.event_type)}
                        aria-describedby={errors.event_type ? 'event_type-error' : undefined}
                    >
                        <option value="in_person">In person</option>
                        <option value="online">Online</option>
                    </Select>
                </FormField>

                {data.event_type === 'in_person' ? (
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField label="Venue name" htmlFor="venue_name" error={errors.venue_name}>
                            <Input
                                id="venue_name"
                                name="venue_name"
                                value={data.venue_name}
                                onChange={(inputEvent) => setData('venue_name', inputEvent.target.value)}
                                invalid={Boolean(errors.venue_name)}
                                aria-describedby={errors.venue_name ? 'venue_name-error' : undefined}
                            />
                        </FormField>

                        <FormField label="Venue address" htmlFor="venue_address" error={errors.venue_address}>
                            <Input
                                id="venue_address"
                                name="venue_address"
                                value={data.venue_address}
                                onChange={(inputEvent) => setData('venue_address', inputEvent.target.value)}
                                invalid={Boolean(errors.venue_address)}
                                aria-describedby={errors.venue_address ? 'venue_address-error' : undefined}
                            />
                        </FormField>
                    </div>
                ) : (
                    <FormField
                        label="Joining URL"
                        htmlFor="online_url"
                        error={errors.online_url}
                        hint="Shared with registered attendees."
                    >
                        <Input
                            id="online_url"
                            name="online_url"
                            type="url"
                            placeholder="https://"
                            value={data.online_url}
                            onChange={(inputEvent) => setData('online_url', inputEvent.target.value)}
                            invalid={Boolean(errors.online_url)}
                            aria-describedby={errors.online_url ? 'online_url-error' : 'online_url-hint'}
                        />
                    </FormField>
                )}
            </section>

            <div className="flex flex-wrap items-center gap-3 border-t border-slate-200 pt-6 dark:border-slate-800">
                <Button type="submit" disabled={processing}>
                    {processing ? 'Saving…' : submitLabel}
                </Button>
                <Link
                    href="/organizer/events"
                    className="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white"
                >
                    Cancel
                </Link>
            </div>
        </form>
    )
}
