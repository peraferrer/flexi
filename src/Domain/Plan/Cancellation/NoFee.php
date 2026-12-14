<?php

declare(strict_types=1);

namespace App\Domain\Plan\Cancellation;

use App\Domain\Booking\Booking;
use App\Domain\Shared\Money;
use DateTimeImmutable;
use Override;

/**
 * Cancelling is always free (e.g. enterprise).
 */
final readonly class NoFee implements CancellationPolicy
{
    #[Override]
    public function fee(Booking $booking, DateTimeImmutable $at): Money
    {
        return Money::zero();
    }
}
