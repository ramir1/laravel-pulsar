<?php

declare(strict_types=1);

namespace Ramir1\LaravelPulsar\Blocks;

use Ramir1\LaravelPulsar\Enums\State;

final class Stat extends Block
{
    public readonly int|float $value;

    public readonly ?string $unit;

    public readonly ?string $delta;

    public readonly ?string $state;

    public function __construct(
        string|int $id,
        int|float $value,
        ?string $label = null,
        ?string $unit = null,
        ?string $delta = null,
        State|string|null $state = null,
    ) {
        parent::__construct($id, $label);

        $this->value = self::number($value, 'value');
        $this->unit = self::str($unit);
        $this->delta = self::str($delta);
        $this->state = self::state($state);
    }

    public function view(): string
    {
        return 'stat';
    }

    protected function fields(): array
    {
        return [
            'value' => $this->value,
            'unit' => $this->unit,
            'delta' => $this->delta,
            'state' => $this->state,
        ];
    }
}
