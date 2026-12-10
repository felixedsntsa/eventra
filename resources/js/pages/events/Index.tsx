import { Head, Link, useForm } from '@inertiajs/react'
import type { FormEvent } from 'react'
import PublicEventCard from '../../components/events/PublicEventCard'
import Button from '../../components/ui/Button'
import FormField from '../../components/ui/FormField'
import Input from '../../components/ui/Input'
import Select from '../../components/ui/Select'
import AppLayout from '../../layouts/AppLayout'
import type { EventType, Paginated, PublicCategoryOption, PublicEventSummary } from '../../types'

type IndexProps = {
    events: Paginated<PublicEventSummary>
    filters: {
        q: string
        category: string | null
        type: EventType | null
        from: string | null
        to: string | null
    }
    categories: PublicCategoryOption[]
}

type FilterValues = {
    q: string
    category: string
    type: EventType | ''
    from: string
    to: string
}

export default function Index({ events, filters, categories }: IndexProps) {
    const { data, setData, get, processing } = useForm<FilterValues>({
        q: filters.q,
        category: filters.category ?? '',
        type: filters.type ?? '',
        from: filters.from ?? '',
        to: filters.to ?? '',
    })

    const hasFilters =
        filters.q !== '' ||
        filters.category !== null ||
        filters.type !== null ||
        filters.from !== null ||
        filters.to !== null

    function submit(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault()
        get('/events', { preserveState: true, preserveScroll: true })
    }

    return (
        <AppLayout title="Discover events">
            <Head title="Discover events" />

            <div className="space-y-6">
                <p className="max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                    Browse published events that are still upcoming. Search by title, description, venue, or
                    address, then narrow the list by category, format, or start date.
                </p>

                <form
                    onSubmit={submit}
                    className="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="sm:col-span-2">
                            <FormField label="Search" htmlFor="q" hint="Title, description, venue, or address.">
                                <Input
                                    id="q"
                                    name="q"
                                    type="search"
                                    value={data.q}
                                    onChange={(inputEvent) => setData('q', inputEvent.target.value)}
                                    placeholder="Try “hackathon” or “Jakarta”"
                                />
                            </FormField>
                        </div>

                        <FormField label="Category" htmlFor="category">
                            <Select
                                id="category"
                                name="category"
                                value={data.category}
                                onChange={(inputEvent) => setData('category', inputEvent.target.value)}
                            >
                                <option value="">All categories</option>
                                {categories.map((category) => (
                                    <option key={category.slug} value={category.slug}>
                                        {category.name}
                                    </option>
                                ))}
                            </Select>
                        </FormField>

                        <FormField label="Format" htmlFor="type">
                            <Select
                                id="type"
                                name="type"
                                value={data.type}
                                onChange={(inputEvent) => setData('type', inputEvent.target.value as EventType | '')}
                            >
                                <option value="">In person and online</option>
                                <option value="in_person">In person</option>
                                <option value="online">Online</option>
                            </Select>
                        </FormField>

                        <FormField label="Starting from" htmlFor="from" hint="Start date, UTC.">
                            <Input
                                id="from"
                                name="from"
                                type="date"
                                value={data.from}
                                onChange={(inputEvent) => setData('from', inputEvent.target.value)}
                            />
                        </FormField>

                        <FormField label="Starting before" htmlFor="to" hint="End of day, UTC.">
                            <Input
                                id="to"
                                name="to"
                                type="date"
                                value={data.to}
                                onChange={(inputEvent) => setData('to', inputEvent.target.value)}
                            />
                        </FormField>

                        <div className="flex items-end gap-3 sm:col-span-2">
                            <Button type="submit" disabled={processing}>
                                {processing ? 'Searching…' : 'Search'}
                            </Button>

                            {hasFilters && (
                                <Link
                                    href="/events"
                                    className="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white"
                                >
                                    Clear filters
                                </Link>
                            )}
                        </div>
                    </div>
                </form>

                {events.data.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center dark:border-slate-700 dark:bg-slate-900">
                        <h2 className="text-lg font-semibold">No events found</h2>
                        <p className="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                            {hasFilters
                                ? 'Try a different search term or clear the filters to see every published event.'
                                : 'No published events are available yet. Check back soon.'}
                        </p>
                    </div>
                ) : (
                    <>
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {events.data.map((event) => (
                                <PublicEventCard key={event.id} event={event} />
                            ))}
                        </div>

                        <div className="flex flex-wrap items-center justify-between gap-3 text-sm text-slate-600 dark:text-slate-400">
                            <span>
                                Showing {events.from ?? 0}–{events.to ?? 0} of {events.total}
                            </span>

                            <div className="flex items-center gap-2">
                                {events.prev_page_url && (
                                    <Link
                                        href={events.prev_page_url}
                                        preserveScroll
                                        className="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                    >
                                        Previous
                                    </Link>
                                )}
                                {events.next_page_url && (
                                    <Link
                                        href={events.next_page_url}
                                        preserveScroll
                                        className="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                    >
                                        Next
                                    </Link>
                                )}
                            </div>
                        </div>
                    </>
                )}
            </div>
        </AppLayout>
    )
}
