import { useForm } from '@inertiajs/react'
import type { FormEvent } from 'react'
import Button from '../ui/Button'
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
        <form onSubmit={submit} className="max-w-2xl space-y-6" noValidate>
            <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <div>
                    <h2 className="text-sm font-semibold text-slate-900 dark:text-slate-100">
                        Category details
                    </h2>
                    <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Categories group events in public filters and organizer forms.
                    </p>
                </div>

                <FormField label="Name" htmlFor="name" error={errors.name}>
                    <Input
                        id="name"
                        name="name"
                        required
                        autoFocus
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
                        placeholder="e.g. tech-conference"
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
                    />
                </FormField>

                <div className="flex items-start gap-3">
                    <input
                        id="is_active"
                        name="is_active"
                        type="checkbox"
                        checked={data.is_active}
                        onChange={(inputEvent) => setData('is_active', inputEvent.target.checked)}
                        className="mt-1 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-slate-700 dark:bg-slate-900 dark:focus:ring-offset-slate-900"
                    />
                    <div>
                        <label
                            htmlFor="is_active"
                            className="block text-sm font-medium text-slate-700 dark:text-slate-200"
                        >
                            Active
                        </label>
                        <p className="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                            Active categories appear in public filters and new event forms. Inactive categories stay
                            attached to existing events but are hidden from new selections.
                        </p>
                    </div>
                </div>
            </section>

            <Button type="submit" disabled={processing} className="min-h-11">
                {processing ? 'Saving…' : submitLabel}
            </Button>
        </form>
    )
}
