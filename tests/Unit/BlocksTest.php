<?php

declare(strict_types=1);

use Ramir1\LaravelPulsar\Blocks\Kv;
use Ramir1\LaravelPulsar\Blocks\Progress;
use Ramir1\LaravelPulsar\Blocks\Sparkline;
use Ramir1\LaravelPulsar\Blocks\Stat;
use Ramir1\LaravelPulsar\Blocks\Status;
use Ramir1\LaravelPulsar\Enums\State;

it('serializes stat without null fields', function () {
    expect((new Stat('orders', 44, 'Orders', 'pcs', '+3', State::Ok))->toArray())->toBe([
        'id' => 'orders', 'view' => 'stat', 'label' => 'Orders', 'value' => 44, 'unit' => 'pcs', 'delta' => '+3', 'state' => 'ok',
    ])->and((new Stat(5, 1.5))->toArray())->toBe(['id' => '5', 'view' => 'stat', 'value' => 1.5]);
});

it('serializes progress', function () {
    expect((new Progress('disk', 40, 200, 'Disk', 'GB', 'warning'))->toArray())->toBe([
        'id' => 'disk', 'view' => 'progress', 'label' => 'Disk', 'value' => 40, 'max' => 200, 'unit' => 'GB', 'state' => 'warning',
    ]);
});

it('rejects non-positive progress max', function () {
    new Progress('disk', 1, 0);
})->throws(InvalidArgumentException::class);

it('serializes status items', function () {
    $block = new Status('services', [
        ['name' => 'DB', 'state' => 'ok'],
        ['name' => 'Queue', 'state' => State::Critical, 'text' => 12],
    ], 'Services');

    expect($block->toArray())->toBe([
        'id' => 'services', 'view' => 'status', 'label' => 'Services', 'items' => [
            ['name' => 'DB', 'state' => 'ok'],
            ['name' => 'Queue', 'state' => 'critical', 'text' => '12'],
        ],
    ]);
});

it('rejects invalid status items', function (array $items) {
    new Status('s', $items);
})->with([
    'no name' => [[['state' => 'ok']]],
    'bad state' => [[['name' => 'a', 'state' => 'red']]],
    'too many' => [array_fill(0, 51, ['name' => 'a'])],
])->throws(InvalidArgumentException::class);

it('accepts kv as a map or as a row list', function () {
    $expected = [['key' => 'PHP', 'value' => '8.3'], ['key' => 'Debug', 'value' => 'false']];

    expect((new Kv('env', ['PHP' => '8.3', 'Debug' => false]))->rows)->toBe($expected)
        ->and((new Kv('env', [['key' => 'PHP', 'value' => 8.3], ['key' => 'Debug', 'value' => false]]))->rows)->toBe($expected);
});

it('rejects invalid kv rows', function (array $rows) {
    new Kv('env', $rows);
})->with([
    'null value' => [['a' => null]],
    'array value' => [['a' => [1]]],
    'too many' => [array_combine(array_map(fn ($i) => "k{$i}", range(1, 101)), range(1, 101))],
])->throws(InvalidArgumentException::class);

it('serializes sparkline and keeps the last 200 values', function () {
    $block = new Sparkline('rps', range(1, 250), '250 rps', 'RPS', 'ok');

    expect($block->values)->toHaveCount(200)
        ->and($block->values[0])->toBe(51)
        ->and($block->toArray())->toMatchArray(['id' => 'rps', 'view' => 'sparkline', 'current' => '250 rps', 'state' => 'ok']);
});

it('rejects empty or non-numeric sparkline values', function (array $values) {
    new Sparkline('rps', $values);
})->with([
    'empty' => [[]],
    'string' => [[1, '2']],
])->throws(InvalidArgumentException::class);

it('rejects an empty id', function () {
    new Stat('  ', 1);
})->throws(InvalidArgumentException::class);

it('truncates label and strings', function () {
    $block = new Stat('a', 1, str_repeat('л', 300), str_repeat('u', 600));

    expect(mb_strlen($block->label))->toBe(200)
        ->and(mb_strlen($block->unit))->toBe(500);
});
