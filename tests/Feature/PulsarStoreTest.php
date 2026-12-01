<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Ramir1\LaravelPulsar\Blocks\Stat;
use Ramir1\LaravelPulsar\Enums\State;
use Ramir1\LaravelPulsar\Facades\Pulsar;

it('upserts blocks by id keeping the first insertion order', function () {
    Pulsar::stat('a', 1)->stat('b', 2)->stat('a', 10);

    expect(Pulsar::payload()['blocks'])->toBe([
        ['id' => 'a', 'view' => 'stat', 'value' => 10],
        ['id' => 'b', 'view' => 'stat', 'value' => 2],
    ]);
});

it('accepts block objects and raw arrays', function () {
    Pulsar::put(new Stat('a', 1.5, 'A'));
    Pulsar::put(['id' => 7, 'view' => 'map', 'label' => 'Custom', 'points' => [1, 2]]);

    expect(Pulsar::block('a'))->toBe(['id' => 'a', 'view' => 'stat', 'label' => 'A', 'value' => 1.5])
        ->and(Pulsar::block(7))->toBe(['id' => '7', 'view' => 'map', 'label' => 'Custom', 'points' => [1, 2]]);
});

it('rejects raw arrays without id or view', function (array $block) {
    Pulsar::put($block);
})->with([
    'no id' => [['view' => 'stat']],
    'empty id' => [['id' => ' ', 'view' => 'stat']],
    'no view' => [['id' => 'a']],
])->throws(InvalidArgumentException::class);

it('forgets a block and flushes everything', function () {
    Pulsar::stat('a', 1)->stat('b', 2)->forget('a');

    expect(array_column(Pulsar::payload()['blocks'], 'id'))->toBe(['b']);

    Pulsar::flush();

    expect(Pulsar::payload()['meta']['state'])->toBe('warning')
        ->and(Pulsar::payload()['blocks'])->toBe([]);
});

it('stores meta fields', function () {
    Pulsar::state(State::Warning)->title('Shop')->summary(str_repeat('x', 600));

    $meta = Pulsar::payload()['meta'];

    expect($meta['state'])->toBe('warning')
        ->and($meta['title'])->toBe('Shop')
        ->and(mb_strlen($meta['summary']))->toBe(500);
});

it('defaults state to ok once something is written', function () {
    Pulsar::stat('a', 1);

    expect(Pulsar::payload()['meta']['state'])->toBe('ok');
});

it('rejects an unknown state', function () {
    Pulsar::state('broken');
})->throws(InvalidArgumentException::class);

it('appends sparkline points and keeps the last 200', function () {
    Pulsar::push('rps', 1, label: 'RPS');

    foreach (range(2, 250) as $value) {
        Pulsar::push('rps', $value, current: "{$value} rps", state: 'ok');
    }

    $block = Pulsar::block('rps');

    expect($block['view'])->toBe('sparkline')
        ->and($block['label'])->toBe('RPS')
        ->and($block['current'])->toBe('250 rps')
        ->and($block['values'])->toHaveCount(200)
        ->and($block['values'][0])->toBe(51)
        ->and(end($block['values']))->toBe(250);
});

it('limits the number of blocks to 100', function () {
    foreach (range(1, 100) as $i) {
        Pulsar::stat("b{$i}", $i);
    }

    Pulsar::stat('b1', 0); // replacing an existing block is fine

    expect(fn () => Pulsar::stat('b101', 1))->toThrow(OverflowException::class);
});

it('uses the configured cache store, key and ttl', function () {
    config()->set('pulsar.cache.key', 'custom:key');

    Pulsar::stat('a', 1);

    expect(Cache::store('array')->get('custom:key')['blocks'])->toHaveKey('a');
});
