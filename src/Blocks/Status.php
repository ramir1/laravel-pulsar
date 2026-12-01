<?php

declare(strict_types=1);

namespace Ramir1\LaravelPulsar\Blocks;

use InvalidArgumentException;
use Ramir1\LaravelPulsar\Enums\State;

final class Status extends Block
{
    public const ITEMS_LIMIT = 50;

    /** @var list<array{name: string, state?: string, text?: string}> */
    public readonly array $items;

    /**
     * @param  array<int, mixed>  $items  each item: [name (required), state, text]
     */
    public function __construct(string|int $id, array $items, ?string $label = null)
    {
        parent::__construct($id, $label);

        if (count($items) > self::ITEMS_LIMIT) {
            throw new InvalidArgumentException('Pulsar status accepts at most '.self::ITEMS_LIMIT.' items.');
        }

        $normalized = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                throw new InvalidArgumentException('Pulsar status item must be an array.');
            }

            $name = self::scalar($item['name'] ?? null, 'name');

            if ($name === null || $name === '') {
                throw new InvalidArgumentException('Pulsar status item requires a [name].');
            }

            $normalized[] = array_filter([
                'name' => $name,
                'state' => self::state($item['state'] ?? null),
                'text' => self::scalar($item['text'] ?? null, 'text'),
            ], static fn (mixed $value): bool => $value !== null);
        }

        $this->items = $normalized;
    }

    public function view(): string
    {
        return 'status';
    }

    protected function fields(): array
    {
        return ['items' => $this->items];
    }
}
