<?php

declare(strict_types=1);

namespace App\Domain\Room;

use InvalidArgumentException;

/**
 * Maximum number of people a room can host. Always at least one.
 */
final readonly class Capacity
{
    private function __construct(private int $value)
    {
        if ($value < 1) {
            throw new InvalidArgumentException("Room capacity must be at least 1, got {$value}.");
        }
    }

    public static function of(int $people): self
    {
        return new self($people);
    }

    public function value(): int
    {
        return $this->value;
    }

    /**
     * Whether a group of people fits: at least one person, at most the capacity (D55).
     */
    public function allows(int $people): bool
    {
        return $people >= 1 && $people <= $this->value;
    }
}
