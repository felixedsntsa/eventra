<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PostgresTimezoneTest extends TestCase
{
    public function test_the_application_and_database_sessions_use_utc(): void
    {
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('UTC', config('database.connections.pgsql.timezone'));
        $this->assertSame('pgsql', DB::getDriverName());

        $timezone = DB::selectOne("select current_setting('TimeZone') as timezone")->timezone;

        $this->assertSame('UTC', $timezone);
    }

    public function test_database_now_matches_application_now(): void
    {
        $databaseEpoch = (float) DB::selectOne('select extract(epoch from now()) as epoch')->epoch;

        $this->assertEqualsWithDelta(microtime(true), $databaseEpoch, 5.0);
    }
}
