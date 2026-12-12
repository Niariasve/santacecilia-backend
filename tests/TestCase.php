<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use LogicException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $config = $app->make('config');

        if (
            $config->get('database.default') !== 'sqlite'
            || $config->get('database.connections.sqlite.database') !== ':memory:'
            || !in_array($config->get('database.connections.sqlite.url'), [null, ''], true)
        ) {
            throw new LogicException('Tests require isolated in-memory SQLite. Clear any cached configuration before retrying.');
        }

        return $app;
    }
}
