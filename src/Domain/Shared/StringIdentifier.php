<?php

declare(strict_types=1);

namespace App\Domain\Shared;

use InvalidArgumentException;

/**
 * Shared behaviour for client-assigned string identifiers (D44, D45).
 *
 * Values are kept exactly as given: no trimming or case folding, because the spec
 * does not define an identifier format (D46). In a real system that format would be
 * a business rule and would live here, in the domain.
 */
trait StringIdentifier
{
    private function __construct(private readonly string $value)
    {
        if ($value === '') {
            throw new InvalidArgumentException(sprintf('%s cannot be empty.', static::class));
        }
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function toString(): string
    {
        return $this->value;
    }
}
