<?php

declare(strict_types=1);

use App\Actions\CheckIn\CheckInTicket;
use App\Enums\TicketVerificationOutcome;
use App\Models\Event;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

require __DIR__.'/../../vendor/autoload.php';

/** @var Application $app */
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$driver = config('database.default');
$database = config("database.connections.{$driver}.database");

if ($driver !== 'pgsql' || ! is_string($database) || ! str_ends_with($database, '_test')) {
    fwrite(STDERR, "Refusing to run concurrency fixture against [{$driver}:{$database}]; expected pgsql on a *_test database.\n");

    exit(1);
}

$eventId = (int) ($argv[1] ?? 0);
$actorId = (int) ($argv[2] ?? 0);
$token = (string) ($argv[3] ?? '');
$startAt = (float) ($argv[4] ?? 0);

$delay = $startAt - microtime(true);

if ($delay > 0) {
    usleep((int) ($delay * 1_000_000));
}

try {
    $result = app(CheckInTicket::class)->handle(
        Event::query()->findOrFail($eventId),
        User::query()->findOrFail($actorId),
        $token,
    );

    /** @var TicketVerificationOutcome $outcome */
    $outcome = $result['outcome'];

    echo $outcome->value."\n";

    exit(match ($outcome) {
        TicketVerificationOutcome::Valid => 0,
        TicketVerificationOutcome::AlreadyCheckedIn => 2,
        default => 3,
    });
} catch (Throwable $exception) {
    fwrite(STDERR, $exception::class.': '.$exception->getMessage()."\n");

    exit(1);
}
