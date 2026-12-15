<?php

namespace Tests\Feature;

use App\Actions\Tickets\TicketToken;
use App\Models\CheckIn;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Process\InvokedProcess;
use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class PostgresCheckInConcurrencyTest extends TestCase
{
    use DatabaseTruncation;

    private const PROCESS_COUNT = 5;

    private const START_DELAY_SECONDS = 4.0;

    public function test_concurrent_scans_of_the_same_ticket_create_exactly_one_check_in(): void
    {
        $event = Event::factory()->create();
        $actor = User::factory()->create();
        $ticket = Ticket::factory()->create([
            'registration_id' => Registration::factory()->create(['event_id' => $event->id])->id,
        ]);
        $token = app(TicketToken::class)->render($ticket);

        $results = $this->runConcurrently($event, $actor, $token);
        $context = $this->describeResults($results);

        $this->assertCount(1, $this->resultsWithExitCode($results, 0), $context);
        $this->assertCount(self::PROCESS_COUNT - 1, $this->resultsWithExitCode($results, 2), $context);

        $this->assertSame(1, CheckIn::where('ticket_id', $ticket->id)->count());
        $this->assertDatabaseCount('check_ins', 1);
        $this->assertDatabaseHas('check_ins', [
            'ticket_id' => $ticket->id,
            'event_id' => $event->id,
            'checked_in_by' => $actor->id,
        ]);

        $ticket->refresh();

        $this->assertSame('checked_in', $ticket->status->value);
        $this->assertNotNull($ticket->checked_in_at);
    }

    protected function tearDown(): void
    {
        $this->truncateDatabaseTables();

        parent::tearDown();
    }

    /**
     * Start every check-in process, then let them race for the same token.
     *
     * @return array<int, ProcessResult>
     */
    private function runConcurrently(Event $event, User $actor, string $token): array
    {
        $startAt = microtime(true) + self::START_DELAY_SECONDS;
        $script = base_path('tests/Fixtures/check_in_ticket.php');

        $processes = [];

        for ($index = 0; $index < self::PROCESS_COUNT; $index++) {
            $processes[] = Process::path(base_path())
                ->env($this->processEnvironment())
                ->timeout(30)
                ->start([
                    PHP_BINARY,
                    $script,
                    (string) $event->id,
                    (string) $actor->id,
                    $token,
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
}
