<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Process\InvokedProcess;
use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class PostgresRegistrationConcurrencyTest extends TestCase
{
    use DatabaseTruncation;

    private const PROCESS_COUNT = 5;

    private const START_DELAY_SECONDS = 4.0;

    public function test_capacity_is_never_exceeded_under_concurrent_registrations(): void
    {
        $event = $this->openEvent(['capacity' => 2]);
        $attendees = User::factory()->count(self::PROCESS_COUNT)->create();

        $results = $this->runConcurrently($event, $attendees->all());
        $context = $this->describeResults($results);

        $this->assertCount(2, $this->resultsWithExitCode($results, 0), $context);
        $this->assertCount(self::PROCESS_COUNT - 2, $this->resultsWithExitCode($results, 2), $context);

        $this->assertSame(2, Registration::where('event_id', $event->id)->count());
        $this->assertSame(2, Registration::where('event_id', $event->id)
            ->where('status', RegistrationStatus::Confirmed)
            ->count());
        $this->assertDatabaseCount('tickets', 2);

        Registration::where('event_id', $event->id)
            ->withCount('ticket')
            ->get()
            ->each(fn (Registration $registration) => $this->assertSame(1, $registration->ticket_count));
    }

    public function test_concurrent_requests_for_the_same_attendee_create_one_ticket(): void
    {
        $event = $this->openEvent();
        $attendee = User::factory()->create();

        $results = $this->runConcurrently($event, array_fill(0, self::PROCESS_COUNT, $attendee));
        $context = $this->describeResults($results);

        $this->assertCount(1, $this->resultsWithExitCode($results, 0), $context);
        $this->assertCount(self::PROCESS_COUNT - 1, $this->resultsWithExitCode($results, 2), $context);

        $this->assertSame(1, Registration::where('event_id', $event->id)->count());
        $this->assertSame(1, Registration::where('event_id', $event->id)
            ->where('attendee_id', $attendee->id)
            ->count());
        $this->assertDatabaseCount('tickets', 1);
    }

    protected function tearDown(): void
    {
        $this->truncateDatabaseTables();

        parent::tearDown();
    }

    /**
     * Start every registration process, then let them race for the same event.
     *
     * @param  array<int, User>  $attendees
     * @return array<int, ProcessResult>
     */
    private function runConcurrently(Event $event, array $attendees): array
    {
        $startAt = microtime(true) + self::START_DELAY_SECONDS;
        $script = base_path('tests/Fixtures/register_attendee.php');

        $processes = [];

        foreach ($attendees as $attendee) {
            $processes[] = Process::path(base_path())
                ->env($this->processEnvironment())
                ->timeout(30)
                ->start([
                    PHP_BINARY,
                    $script,
                    (string) $event->id,
                    (string) $attendee->id,
                    (string) $startAt,
                ]);
        }

        try {
            return array_map(
                fn (InvokedProcess $process): ProcessResult => $process->wait(),
                $processes,
            );
        } finally {
            foreach ($processes as $process) {
                if ($process->running()) {
                    $process->stop(1);
                }
            }
        }
    }

    /**
     * @param  array<int, ProcessResult>  $results
     * @return array<int, ProcessResult>
     */
    private function resultsWithExitCode(array $results, int $exitCode): array
    {
        return array_values(array_filter(
            $results,
            fn (ProcessResult $result): bool => $result->exitCode() === $exitCode,
        ));
    }

    /**
     * @param  array<int, ProcessResult>  $results
     */
    private function describeResults(array $results): string
    {
        return implode(PHP_EOL, array_map(
            fn (ProcessResult $result, int $index): string => sprintf(
                'process %d exit=%d output=%s error=%s',
                $index,
                $result->exitCode(),
                trim($result->output()),
                trim($result->errorOutput()),
            ),
            $results,
            array_keys($results),
        ));
    }

    /**
     * @return array<string, string>
     */
    private function processEnvironment(): array
    {
        $connection = config('database.connections.pgsql');

        return [
            'APP_ENV' => 'testing',
            'APP_KEY' => (string) config('app.key'),
            'DB_CONNECTION' => 'pgsql',
            'DB_HOST' => (string) ($connection['host'] ?? '127.0.0.1'),
            'DB_PORT' => (string) ($connection['port'] ?? '5432'),
            'DB_DATABASE' => (string) ($connection['database'] ?? 'eventra_test'),
            'DB_USERNAME' => (string) ($connection['username'] ?? ''),
            'DB_PASSWORD' => (string) ($connection['password'] ?? ''),
            'DB_SSLMODE' => (string) ($connection['sslmode'] ?? 'prefer'),
            'DB_TIMEZONE' => 'UTC',
            'CACHE_STORE' => 'array',
            'MAIL_MAILER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
            'SESSION_DRIVER' => 'array',
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function openEvent(array $attributes = []): Event
    {
        $startsAt = now()->addWeek();

        return Event::factory()->published()->create(array_merge([
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(3),
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addDays(2),
            'capacity' => 20,
        ], $attributes));
    }
}
