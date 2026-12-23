<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $connection = config('database.default');
        $database = (string) config("database.connections.$connection.database");
        if ($connection === 'mysql' && ! str_ends_with($database, '_test')) {
            $this->fail("Refusing to run tests against the MySQL database '$database'. Use a database whose name ends in _test.");
        }
    }
}
