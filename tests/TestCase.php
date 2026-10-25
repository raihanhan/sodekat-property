<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Refuse to run against anything but a dedicated PostgreSQL test database,
     * before RefreshDatabase gets a chance to wipe it.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");

        if ($connection !== 'pgsql' || ! is_string($database) || ! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Tests must run on a PostgreSQL database whose name ends in '_test'; got [{$connection}:{$database}]. Run `php artisan config:clear` if configuration is cached."
            );
        }

        return $app;
    }

    /**
     * Feature tests must not depend on a fresh frontend build (public/build manifest).
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
