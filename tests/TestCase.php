<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->guardAgainstUnsafeTestDatabase();
    }

    private function guardAgainstUnsafeTestDatabase(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException(
                'Tests must run on PostgreSQL, not ['.DB::getDriverName().'].'
            );
        }

        if (! str_ends_with(DB::getDatabaseName(), '_test')) {
            throw new RuntimeException(
                'Refusing to run tests against ['.DB::getDatabaseName().']; expected a *_test database.'
            );
        }
    }
}
