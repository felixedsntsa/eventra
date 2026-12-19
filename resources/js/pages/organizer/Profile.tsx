import { Head, Link, useForm } from '@inertiajs/react'
import type { FormEvent } from 'react'
import Button from '../../components/ui/Button'
import { cardClassName } from '../../components/ui/Card'
import FormField from '../../components/ui/FormField'
import Input from '../../components/ui/Input'
import Textarea from '../../components/ui/Textarea'
import AppLayout from '../../layouts/AppLayout'
import { isFinePointer } from '../../lib/focus'
import { textLinkClassName } from '../../lib/styles'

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
                <form onSubmit={submit} className={`${cardClassName} space-y-5`} noValidate autoComplete="off">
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
                            autoFocus={isFinePointer()}
                            value={data.display_name}
                            onChange={(event) => setData('display_name', event.target.value)}
                            invalid={Boolean(errors.display_name)}
                            aria-describedby={errors.display_name ? 'display_name-error' : 'display_name-hint'}
                        />
                    </FormField>

                    <FormField label="About your events" htmlFor="description" error={errors.description}>
                        <Textarea
                            id="description"
                            name="description"
                            rows={5}
                            value={data.description}
                            onChange={(event) => setData('description', event.target.value)}
                            invalid={Boolean(errors.description)}
                            aria-describedby={errors.description ? 'description-error' : undefined}
                        />
                    </FormField>

                    <div className="flex flex-wrap items-center gap-3 border-t border-line pt-5">
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Saving…' : 'Save changes'}
                        </Button>
                        <Link href="/organizer" className={textLinkClassName}>
                            Cancel
                        </Link>
                    </div>
                </form>
            </div>
        </AppLayout>
    )
}
