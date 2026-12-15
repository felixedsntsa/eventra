<?php

declare(strict_types=1);

use App\Actions\Registrations\RegisterForEvent;
use App\Models\Event;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Validation\ValidationException;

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
$attendeeId = (int) ($argv[2] ?? 0);
$startAt = (float) ($argv[3] ?? 0);

$delay = $startAt - microtime(true);

if ($delay > 0) {
    usleep((int) ($delay * 1_000_000));
}

try {
    app(RegisterForEvent::class)->handle(
        Event::query()->findOrFail($eventId),
        User::query()->findOrFail($attendeeId),
    );

    echo "registered\n";

    exit(0);
} catch (ValidationException $exception) {
    $reason = $exception->errors()['registration'][0] ?? 'unknown';

    echo 'rejected:'.$reason."\n";

    exit(2);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception::class.': '.$exception->getMessage()."\n");

    exit(1);
}
