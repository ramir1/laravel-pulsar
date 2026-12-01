<?php

declare(strict_types=1);

namespace Ramir1\LaravelPulsar\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Ramir1\LaravelPulsar\Pulsar put(\Ramir1\LaravelPulsar\Blocks\Block|array $block)
 * @method static \Ramir1\LaravelPulsar\Pulsar stat(string|int $id, int|float $value, ?string $label = null, ?string $unit = null, ?string $delta = null, \Ramir1\LaravelPulsar\Enums\State|string|null $state = null)
 * @method static \Ramir1\LaravelPulsar\Pulsar progress(string|int $id, int|float $value, int|float $max = 100, ?string $label = null, ?string $unit = null, \Ramir1\LaravelPulsar\Enums\State|string|null $state = null)
 * @method static \Ramir1\LaravelPulsar\Pulsar status(string|int $id, array $items, ?string $label = null)
 * @method static \Ramir1\LaravelPulsar\Pulsar kv(string|int $id, array $rows, ?string $label = null)
 * @method static \Ramir1\LaravelPulsar\Pulsar sparkline(string|int $id, array $values, ?string $current = null, ?string $label = null, \Ramir1\LaravelPulsar\Enums\State|string|null $state = null)
 * @method static \Ramir1\LaravelPulsar\Pulsar push(string|int $id, int|float $value, ?string $current = null, ?string $label = null, \Ramir1\LaravelPulsar\Enums\State|string|null $state = null)
 * @method static \Ramir1\LaravelPulsar\Pulsar state(\Ramir1\LaravelPulsar\Enums\State|string $state)
 * @method static \Ramir1\LaravelPulsar\Pulsar title(?string $title)
 * @method static \Ramir1\LaravelPulsar\Pulsar summary(?string $summary)
 * @method static \Ramir1\LaravelPulsar\Pulsar preview(array $ids)
 * @method static array|null block(string|int $id)
 * @method static \Ramir1\LaravelPulsar\Pulsar forget(string|int $id)
 * @method static \Ramir1\LaravelPulsar\Pulsar flush()
 * @method static array payload()
 *
 * @see \Ramir1\LaravelPulsar\Pulsar
 */
class Pulsar extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Ramir1\LaravelPulsar\Pulsar::class;
    }
}
