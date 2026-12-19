import { Head, Link, useForm } from '@inertiajs/react'
import type { FormEvent } from 'react'
import PublicEventCard from '../../components/events/PublicEventCard'
import Button, { buttonClassName } from '../../components/ui/Button'
import { cardClassName } from '../../components/ui/Card'
import EmptyState from '../../components/ui/EmptyState'
import FormField from '../../components/ui/FormField'
import Input from '../../components/ui/Input'
import Pagination from '../../components/ui/Pagination'
import Select from '../../components/ui/Select'
import AppLayout from '../../layouts/AppLayout'
import { pageIntroClassName, textLinkClassName } from '../../lib/styles'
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
                <p className={pageIntroClassName}>
                    Browse published events that are still upcoming. Search by title, description, venue, or
                    address, then narrow the list by category, format, or start date.
                </p>

                <form onSubmit={submit} className={cardClassName} autoComplete="off">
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
                                    aria-describedby="q-hint"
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

                        <div className="flex flex-wrap items-center gap-3 sm:col-span-2">
                            <Button type="submit" disabled={processing}>
                                {processing ? 'Searching…' : 'Search'}
                            </Button>

                            {hasFilters && (
                                <Link href="/events" className={textLinkClassName}>
                                    Clear filters
                                </Link>
                            )}
                        </div>
                    </div>
                </form>

                {events.data.length === 0 ? (
                    <EmptyState
                        title="No events found"
                        description={
                            hasFilters
                                ? 'Try a different search term or clear the filters to see every published event.'
                                : 'No published events are available yet. Check back soon.'
                        }
                        action={
                            hasFilters ? (
                                <Link href="/events" className={buttonClassName({ variant: 'secondary' })}>
                                    Clear filters
                                </Link>
                            ) : undefined
                        }
                    />
                ) : (
                    <>
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {events.data.map((event) => (
                                <PublicEventCard key={event.id} event={event} />
                            ))}
                        </div>

                        <Pagination paginator={events} />
                    </>
                )}
            </div>
        </AppLayout>
    )
}
