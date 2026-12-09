import { Head, Link, useForm } from '@inertiajs/react'
import type { FormEvent } from 'react'
import Button from '../../components/ui/Button'
import FormField from '../../components/ui/FormField'
import Input from '../../components/ui/Input'
import AppLayout from '../../layouts/AppLayout'

type ProfileProps = {
    profile: {
        id: number
        display_name: string
        description: string | null
    }
}

export default function Profile({ profile }: ProfileProps) {
    const { data, setData, put, processing, errors } = useForm({
        display_name: profile.display_name,
        description: profile.description ?? '',
    })

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault()
        put(`/organizer/profile/${profile.id}`)
    }

    return (
        <AppLayout title="Organizer profile">
            <Head title="Edit organizer profile" />

            <div className="max-w-xl">
                <form onSubmit={submit} className="space-y-4" noValidate>
                    <FormField
                        label="Organizer name"
                        htmlFor="display_name"
                        error={errors.display_name}
                        hint="Shown on your public event pages."
                    >
                        <Input
                            id="display_name"
                            name="display_name"
                            required
                            autoFocus
                            value={data.display_name}
                            onChange={(event) => setData('display_name', event.target.value)}
                            invalid={Boolean(errors.display_name)}
                            aria-describedby={errors.display_name ? 'display_name-error' : 'display_name-hint'}
                        />
                    </FormField>

                    <FormField label="About your events" htmlFor="description" error={errors.description}>
                        <textarea
                            id="description"
                            name="description"
                            rows={5}
                            value={data.description}
                            onChange={(event) => setData('description', event.target.value)}
                            className="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-900"
                            aria-invalid={Boolean(errors.description) || undefined}
                            aria-describedby={errors.description ? 'description-error' : undefined}
                        />
                    </FormField>

                    <div className="flex items-center gap-3">
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Saving…' : 'Save changes'}
                        </Button>
                        <Link
                            href="/organizer"
                            className="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white"
                        >
                            Cancel
                        </Link>
                    </div>
                </form>
            </div>
        </AppLayout>
    )
}
