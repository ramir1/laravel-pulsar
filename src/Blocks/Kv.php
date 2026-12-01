<?php

declare(strict_types=1);

namespace Ramir1\LaravelPulsar\Blocks;

use InvalidArgumentException;

final class Kv extends Block
{
    public const ROWS_LIMIT = 100;

    /** @var list<array{key: string, value: string}> */
    public readonly array $rows;

    /**
     * Rows as a list of ['key' => ..., 'value' => ...] or as an associative map key => value.
     *
     * @param  array<int|string, mixed>  $rows
     */
    public function __construct(string|int $id, array $rows, ?string $label = null)
    {
        parent::__construct($id, $label);

        if (count($rows) > self::ROWS_LIMIT) {
            throw new InvalidArgumentException('Pulsar kv accepts at most '.self::ROWS_LIMIT.' rows.');
        }

        $pairs = self::isRowList($rows)
            ? array_map(static fn (array $row): array => [$row['key'], $row['value']], $rows)
            : array_map(null, array_keys($rows), array_values($rows));

        $normalized = [];

        foreach ($pairs as [$key, $value]) {
            $key = self::scalar($key, 'key');
            $value = self::scalar($value, 'value');

            if ($key === null || $key === '' || $value === null) {
                throw new InvalidArgumentException('Pulsar kv row requires a [key] and a [value].');
            }

            $normalized[] = ['key' => $key, 'value' => $value];
        }

        $this->rows = $normalized;
    }

    public function view(): string
    {
        return 'kv';
    }

    protected function fields(): array
    {
        return ['rows' => $this->rows];
    }

    /**
     * @param  array<int|string, mixed>  $rows
     */
    private static function isRowList(array $rows): bool
    {
        if ($rows === [] || ! array_is_list($rows)) {
            return false;
        }

        foreach ($rows as $row) {
            if (! is_array($row) || ! array_key_exists('key', $row) || ! array_key_exists('value', $row)) {
                return false;
            }
        }

        return true;
    }
}
