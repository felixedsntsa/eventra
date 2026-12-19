import { isFinePointer } from '../../lib/focus'
import { useForm } from '@inertiajs/react'
import type { FormEvent } from 'react'
import Button from '../ui/Button'
import { cardClassName } from '../ui/Card'
import FormField from '../ui/FormField'
import Input from '../ui/Input'
import Textarea from '../ui/Textarea'
import type { AdminCategory } from '../../types'

type CategoryFormValues = {
    name: string
    slug: string
    description: string
    is_active: boolean
}

type CategoryFormProps = {
    category?: AdminCategory
    submitLabel?: string
}

export default function CategoryForm({ category, submitLabel = 'Save category' }: CategoryFormProps) {
    const { data, setData, post, put, processing, errors } = useForm<CategoryFormValues>({
        name: category?.name ?? '',
        slug: category?.slug ?? '',
        description: category?.description ?? '',
        is_active: category?.is_active ?? true,
    })

    function submit(formEvent: FormEvent<HTMLFormElement>) {
        formEvent.preventDefault()

        if (category) {
            put(`/admin/categories/${category.id}`, { preserveScroll: true })
        } else {
            post('/admin/categories', { preserveScroll: true })
        }
    }

    return (
        <form onSubmit={submit} className="max-w-2xl space-y-6" noValidate autoComplete="off">
            <section className={`${cardClassName} space-y-5`}>
                <div>
                    <h2 className="text-base font-semibold text-ink">Category details</h2>
                    <p className="mt-1 text-xs leading-relaxed text-subtle">
                        Categories group events in public filters and organizer forms.
                    </p>
                </div>

                <FormField label="Name" htmlFor="name" error={errors.name}>
                    <Input
                        id="name"
                        name="name"
                        required
                        autoFocus={isFinePointer()}
                        value={data.name}
                        onChange={(inputEvent) => setData('name', inputEvent.target.value)}
                        invalid={Boolean(errors.name)}
                        aria-describedby={errors.name ? 'name-error' : undefined}
                    />
                </FormField>

                <FormField
                    label="Slug"
                    htmlFor="slug"
                    error={errors.slug}
                    hint={
                        category
                            ? 'Used in public filter URLs. Clear it to keep the current slug.'
                            : 'Leave blank to generate from the name. Lowercase letters, numbers, and hyphens.'
                    }
                >
                    <Input
                        id="slug"
                        name="slug"
                        value={data.slug}
                        onChange={(inputEvent) => setData('slug', inputEvent.target.value)}
                        invalid={Boolean(errors.slug)}
                        spellCheck={false}
                        placeholder="e.g. tech-conference"
                        aria-describedby={errors.slug ? 'slug-error' : 'slug-hint'}
                    />
                </FormField>

                <FormField
                    label="Description"
                    htmlFor="description"
                    error={errors.description}
                    hint="Optional short description shown to administrators."
                >
                    <Textarea
                        id="description"
                        name="description"
                        rows={4}
                        value={data.description}
                        onChange={(inputEvent) => setData('description', inputEvent.target.value)}
                        invalid={Boolean(errors.description)}
                        aria-describedby={errors.description ? 'description-error' : 'description-hint'}
                    />
                </FormField>

                <label
                    htmlFor="is_active"
                    className="flex cursor-pointer items-start gap-3 rounded-lg border border-line p-4 transition-colors hover:bg-panel focus-within:border-focus focus-within:ring-2 focus-within:ring-brand-line"
                >
                    <input
                        id="is_active"
                        name="is_active"
                        type="checkbox"
                        checked={data.is_active}
                        onChange={(inputEvent) => setData('is_active', inputEvent.target.checked)}
                        className="mt-0.5 h-4 w-4 shrink-0 rounded border-control-line accent-brand-solid focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
                    />
                    <span className="min-w-0">
                        <span className="block text-sm font-medium text-ink-soft">Active</span>
                        <span className="mt-1 block text-xs leading-relaxed text-subtle">
                            Active categories appear in public filters and new event forms. Inactive categories
                            stay attached to existing events but are hidden from new selections.
                        </span>
                    </span>
                </label>
            </section>

            <Button type="submit" disabled={processing}>
                {processing ? 'Saving…' : submitLabel}
            </Button>
        </form>
    )
}
