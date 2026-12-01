<?php

declare(strict_types=1);

namespace Ramir1\LaravelPulsar\Blocks;

use InvalidArgumentException;
use Ramir1\LaravelPulsar\Enums\State;

/**
 * A block of the Pulsar contract v0.1. Subclasses validate their input so that
 * Pulsar never has to turn the block into a fallback.
 */
abstract class Block
{
    public const LABEL_LIMIT = 200;

    public const STRING_LIMIT = 500;

    public readonly string $id;

    public readonly ?string $label;

    public function __construct(string|int $id, ?string $label = null)
    {
        $id = self::str((string) $id);

        if ($id === null || trim($id) === '') {
            throw new InvalidArgumentException('Pulsar block id must not be empty.');
        }

        $this->id = $id;
        $this->label = self::str($label, self::LABEL_LIMIT);
    }

    abstract public function view(): string;

    /**
     * View-specific fields; null values are dropped from the output.
     *
     * @return array<string, mixed>
     */
    abstract protected function fields(): array;

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter(
            ['id' => $this->id, 'view' => $this->view(), 'label' => $this->label] + $this->fields(),
            static fn (mixed $value): bool => $value !== null,
        );
    }

    protected static function str(?string $value, int $limit = self::STRING_LIMIT): ?string
    {
        return $value === null ? null : mb_substr($value, 0, $limit);
    }

    /**
     * Converts a scalar to a contract string (numbers become strings).
     */
    protected static function scalar(mixed $value, string $field): ?string
    {
        return match (true) {
            $value === null => null,
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value) => self::str((string) $value),
            $value instanceof \Stringable => self::str((string) $value),
            default => throw new InvalidArgumentException("Pulsar field [{$field}] must be a scalar."),
        };
    }

    protected static function state(State|string|null $state): ?string
    {
        return $state === null ? null : State::parse($state)->value;
    }

    protected static function number(mixed $value, string $field): int|float
    {
        if (! is_int($value) && ! is_float($value)) {
            throw new InvalidArgumentException("Pulsar field [{$field}] must be a number.");
        }

        return $value;
    }
}
