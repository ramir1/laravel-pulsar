<?php

declare(strict_types=1);

use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Cache;
use Ramir1\LaravelPulsar\Facades\Pulsar;
use Ramir1\LaravelPulsar\LaravelPulsarServiceProvider;

const DISABLED_STATUS_URL = '/pulsar/v0.1/status';

function disablePulsar(): void
{
    config()->set('pulsar.enabled', false);
}

it('answers 404 when disabled even with a valid token', function () {
    disablePulsar();

    $this->getJson(DISABLED_STATUS_URL, ['Authorization' => 'Bearer secret-token'])->assertNotFound();
});

it('ignores writes when disabled', function () {
    disablePulsar();

    Pulsar::stat('a', 1)
        ->push('rps', 5)
        ->state('critical')
        ->title('T')
        ->summary('S')
        ->preview(['a'])
        ->forget('a');

    expect(Cache::get('pulsar:payload'))->toBeNull();
});

it('keeps stored data untouched when disabled', function () {
    Pulsar::stat('a', 1);
    $stored = Cache::get('pulsar:payload');

    disablePulsar();
    Pulsar::stat('a', 2)->forget('a')->flush();

    expect(Cache::get('pulsar:payload'))->toBe($stored);
});

it('returns the empty stub and no blocks when disabled', function () {
    Pulsar::stat('a', 1);

    disablePulsar();

    expect(Pulsar::payload())->toBe([
        'pulsar' => '0.1',
        'meta' => [
            'state' => 'warning',
            'title' => 'Test shop',
            'summary' => 'No data collected yet',
        ],
        'blocks' => [],
    ])->and(Pulsar::block('a'))->toBeNull();
});

it('still validates input when disabled', function () {
    disablePulsar();

    Pulsar::stat('', 1);
})->throws(InvalidArgumentException::class);

it('does not register the route when disabled before boot', function () {
    $this->app['config']->set('pulsar.enabled', false);
    $this->app['router']->setRoutes(new RouteCollection);

    (new LaravelPulsarServiceProvider($this->app))->boot();

    expect($this->app['router']->has('pulsar.status'))->toBeFalse();
});
