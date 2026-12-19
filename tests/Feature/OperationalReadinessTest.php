<?php

namespace Tests\Feature;

use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\RegistrationConfirmed;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Queue\Events\QueueBusy;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class OperationalReadinessTest extends TestCase
{
    public function test_health_endpoint_reports_up_when_database_and_cache_are_available(): void
    {
        $this->getJson('/up')
            ->assertOk()
            ->assertJson(['status' => 'up']);
    }

    public function test_scheduler_registers_queue_monitoring_and_pruning_tasks(): void
    {
        Artisan::call('schedule:list');
        $output = Artisan::output();

        $this->assertStringContainsString('queue:monitor default --max=1000', $output);
        $this->assertStringContainsString('queue:prune-failed --hours=168', $output);
        $this->assertStringContainsString('queue:prune-batches --hours=48', $output);
    }

    public function test_queue_busy_events_log_a_warning_with_monitoring_context(): void
    {
        Log::spy();

        event(new QueueBusy('database', 'default', 1500));

        Log::shouldHaveReceived('warning')
            ->once()
            ->with('Queue backlog exceeded monitoring threshold.', [
                'connection' => 'database',
                'queue' => 'default',
                'size' => 1500,
            ]);
    }

    public function test_confirmation_notification_configures_retries_and_backoff(): void
    {
        $notification = new RegistrationConfirmed(new Registration, new Ticket);
        $queued = new SendQueuedNotifications(new User, $notification);

        $this->assertSame(3, $queued->tries);
        $this->assertSame([60, 300], $queued->backoff());
    }
}
