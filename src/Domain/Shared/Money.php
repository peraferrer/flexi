<?php

declare(strict_types=1);

namespace App\Domain\Shared;

use InvalidArgumentException;

/**
 * Non-negative amount of money stored as integer cents.
 *
 * Floats are never used: IEEE 754 cannot represent most decimal amounts exactly
 * (e.g. 33.30 * 0.15 = 4.99499…), so every operation is done in integer arithmetic
 * and rounding (half-up to the cent) lives only in this class. See D29.
 */
final readonly class Money
{
    private const string FORMAT = '/^(\d+)\.(\d{2})$/';

    private function __construct(private int $cents)
    {
        if ($cents < 0) {
            throw new InvalidArgumentException("Money cannot be negative, got {$cents} cents.");
        }
    }

    /**
     * @param  string  $amount  Decimal amount with exactly two decimals, e.g. "20.00".
     */
    public static function fromString(string $amount): self
    {
        if (preg_match(self::FORMAT, $amount, $parts) !== 1) {
            throw new InvalidArgumentException("Invalid money amount \"{$amount}\": expected format 0.00.");
        }

        return new self((int) $parts[1] * 100 + (int) $parts[2]);
    }

    public static function fromCents(int $cents): self
    {
        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function cents(): int
    {
        return $this->cents;
    }

    /**
     * Multiplies by numerator/denominator rounding half-up to the cent.
     *
     * round(c * n / d) with half-up for non-negative values equals
     * floor((2 * c * n + d) / (2 * d)), computed exactly with integers.
     */
    public function multiplyByFraction(int $numerator, int $denominator): self
    {
        if ($denominator <= 0 || $numerator < 0) {
            throw new InvalidArgumentException(
                "Invalid fraction {$numerator}/{$denominator}: numerator must be >= 0 and denominator > 0.",
            );
        }

        return new self(intdiv(2 * $this->cents * $numerator + $denominator, 2 * $denominator));
    }

    public function isPositive(): bool
    {
        return $this->cents > 0;
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    public function toString(): string
    {
        return sprintf('%d.%02d', intdiv($this->cents, 100), $this->cents % 100);
    }
}
