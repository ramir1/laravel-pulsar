<?php

declare(strict_types=1);

namespace Ramir1\LaravelPulsar\Blocks;

use InvalidArgumentException;
use Ramir1\LaravelPulsar\Enums\State;

final class Progress extends Block
{
    public readonly int|float $value;

    public readonly int|float $max;

    public readonly ?string $unit;

    public readonly ?string $state;

    public function __construct(
        string|int $id,
        int|float $value,
        int|float $max = 100,
        ?string $label = null,
        ?string $unit = null,
        State|string|null $state = null,
    ) {
        parent::__construct($id, $label);

        if ($max <= 0) {
            throw new InvalidArgumentException('Pulsar progress [max] must be greater than 0.');
        }

        $this->value = self::number($value, 'value');
        $this->max = self::number($max, 'max');
        $this->unit = self::str($unit);
        $this->state = self::state($state);
    }

    public function view(): string
    {
        return 'progress';
    }

    protected function fields(): array
    {
        return [
            'value' => $this->value,
            'max' => $this->max,
            'unit' => $this->unit,
            'state' => $this->state,
        ];
    }
}
