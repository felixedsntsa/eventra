<?php

namespace App\Http\Requests\Concerns;

use App\Enums\EventType;
use App\Models\Event;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ValidatesEventInput
{
    /**
     * Treat zone-less datetime input as wall time in the event timezone and
     * convert it to UTC before validation and persistence.
     */
    protected function prepareForValidation(): void
    {
        $timezone = $this->input('timezone');
        $event = $this->route('event');

        if ((! is_string($timezone) || $timezone === '') && $event instanceof Event) {
            $timezone = $event->timezone;
        }

        if (! is_string($timezone) || $timezone === '') {
            $timezone = config('app.timezone');
        }

        $pattern = '/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2})?$/';

        foreach (['starts_at', 'ends_at', 'registration_opens_at', 'registration_closes_at'] as $field) {
            $value = $this->input($field);

            if (! is_string($value) || preg_match($pattern, $value) !== 1) {
                continue;
            }

            try {
                $this->merge([
                    $field => Carbon::parse($value, $timezone)->utc()->format('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable) {
                // Leave the raw value so the timezone or date rule reports it.
            }
        }
    }

    /**
     * Validation rules shared by event create and update requests.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function eventRules(?Event $event = null): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'slug' => [
                'sometimes',
                'nullable',
                'string',
                'max:180',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique(Event::class, 'slug')->ignore($event),
            ],
            'summary' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:20000'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'event_type' => ['required', Rule::enum(EventType::class)],
            'venue_name' => ['nullable', 'string', 'max:150'],
            'venue_address' => ['nullable', 'string', 'max:255'],
            'online_url' => ['nullable', 'url', 'max:2048'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'timezone' => ['nullable', 'timezone'],
            'registration_opens_at' => ['nullable', 'date'],
            'registration_closes_at' => ['nullable', 'date'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    /**
     * Validate schedule invariants using submitted or existing values.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $event = $this->route('event');
                $event = $event instanceof Event ? $event : null;

                $startsAt = $this->input('starts_at', $event?->starts_at);
                $endsAt = $this->input('ends_at', $event?->ends_at);

                if ($startsAt !== null && $endsAt !== null && Carbon::parse($endsAt)->lte(Carbon::parse($startsAt))) {
                    $validator->errors()->add('ends_at', 'The end time must be after the start time.');
                }

                $registrationOpensAt = $this->input('registration_opens_at', $event?->registration_opens_at);
                $registrationClosesAt = $this->input('registration_closes_at', $event?->registration_closes_at);

                if ($registrationOpensAt !== null && $registrationClosesAt !== null && Carbon::parse($registrationClosesAt)->lt(Carbon::parse($registrationOpensAt))) {
                    $validator->errors()->add('registration_closes_at', 'The registration close time must not be before the open time.');
                }
            },
        ];
    }
}
