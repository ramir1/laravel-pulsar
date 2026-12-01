<?php

declare(strict_types=1);

namespace Ramir1\LaravelPulsar\Enums;

use InvalidArgumentException;

enum State: string
{
    case Ok = 'ok';
    case Warning = 'warning';
    case Critical = 'critical';

    public static function parse(self|string $state): self
    {
        if ($state instanceof self) {
            return $state;
        }

        return self::tryFrom($state)
            ?? throw new InvalidArgumentException("Invalid Pulsar state [{$state}], expected ok|warning|critical.");
    }
}
