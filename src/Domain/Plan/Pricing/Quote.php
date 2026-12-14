<?php

declare(strict_types=1);

namespace App\Domain\Plan\Pricing;

use App\Domain\Shared\Money;
use InvalidArgumentException;

/**
 * Result of pricing a booking (D78): the price and the plan's included half hours it
 * consumed, so they can be given back when the booking is cancelled.
 */
final readonly class Quote
{
    public function __construct(
        public Money $price,
        public int $includedHalfHours = 0,
    ) {
        if ($includedHalfHours < 0) {
            throw new InvalidArgumentException("Included half hours cannot be negative, got {$includedHalfHours}.");
        }
    }
}
