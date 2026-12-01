<?php

declare(strict_types=1);

namespace Ramir1\LaravelPulsar\Blocks;

use InvalidArgumentException;
use Ramir1\LaravelPulsar\Enums\State;

final class Sparkline extends Block
{
    public const VALUES_LIMIT = 200;

    /** @var list<int|float> */
    public readonly array $values;

    public readonly ?string $current;

    public readonly ?string $state;

    /**
     * Only the last VALUES_LIMIT values are kept.
     *
     * @param  array<int, int|float>  $values
     */
    public function __construct(
        string|int $id,
        array $values,
        ?string $current = null,
        ?string $label = null,
        State|string|null $state = null,
    ) {
        parent::__construct($id, $label);

        if ($values === []) {
            throw new InvalidArgumentException('Pulsar sparkline requires at least one value.');
        }

        $values = array_map(static fn (mixed $value): int|float => self::number($value, 'values'), array_values($values));

        $this->values = array_slice($values, -self::VALUES_LIMIT);
        $this->current = self::str($current);
        $this->state = self::state($state);
    }

    public function view(): string
    {
        return 'sparkline';
    }

    protected function fields(): array
    {
        return [
            'values' => $this->values,
            'current' => $this->current,
            'state' => $this->state,
        ];
    }
}
