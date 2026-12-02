<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as LaravelTestCase;
use RuntimeException;

abstract class TestCase extends LaravelTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $database = $app['config']->get('database.connections.mysql.database');

        if (! $app->environment('testing') || $database !== 'wu_foundation_test') {
            throw new RuntimeException('Run this suite using the dedicated MySQL database wu_foundation_test.');
        }

        return $app;
    }
}
