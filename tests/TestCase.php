<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $this->guardAgainstUnsafeEnvironmentBeforeBoot();

        parent::setUp();

        $this->withoutVite();
        $this->guardAgainstUnsafeTestDatabase();
    }

    /**
     * Refuse to boot the test suite before RefreshDatabase can migrate a database.
     */
    private function guardAgainstUnsafeEnvironmentBeforeBoot(): void
    {
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? null;
        $database = $_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? null;

        if (is_string($connection) && $connection !== 'pgsql') {
            throw new RuntimeException(
                'Tests must run on PostgreSQL, not ['.$connection.'].'
            );
        }

        if (is_string($database) && ! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                'Refusing to run tests against ['.$database.']; expected a *_test database.'
            );
        }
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
