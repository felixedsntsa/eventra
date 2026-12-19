import { Head, useForm } from '@inertiajs/react'
import type { FormEvent } from 'react'
import Button from '../../components/ui/Button'
import { cardClassName } from '../../components/ui/Card'
import FormField from '../../components/ui/FormField'
import Input from '../../components/ui/Input'
import Textarea from '../../components/ui/Textarea'
import AppLayout from '../../layouts/AppLayout'
import { isFinePointer } from '../../lib/focus'
import { pageIntroClassName } from '../../lib/styles'

export default function Onboarding() {
    const { data, setData, post, processing, errors } = useForm({
        display_name: '',
        description: '',
    })

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault()
        post('/organizer/onboarding')
    }

    return (
        <AppLayout title="Become an organizer">
            <Head title="Become an organizer" />

            <div className="max-w-xl">
                <p className={pageIntroClassName}>
                    Tell attendees who is hosting your events. You can change these details later.
                </p>

                <form
                    onSubmit={submit}
                    className={`${cardClassName} mt-6 space-y-5`}
                    noValidate
                    autoComplete="off"
                >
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

                    <Button type="submit" disabled={processing}>
                        {processing ? 'Creating profile…' : 'Create organizer profile'}
                    </Button>
                </form>
            </div>
        </AppLayout>
    )
}
