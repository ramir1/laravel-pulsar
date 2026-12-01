<?php

declare(strict_types=1);

namespace Ramir1\LaravelPulsar\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use Ramir1\LaravelPulsar\LaravelPulsarServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [LaravelPulsarServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('cache.default', 'array');
        $app['config']->set('pulsar.token', 'secret-token');
        $app['config']->set('pulsar.title', 'Test shop');
    }
}
