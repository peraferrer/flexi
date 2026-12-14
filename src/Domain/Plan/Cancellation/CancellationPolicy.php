<?php

declare(strict_types=1);

namespace App\Domain\Plan\Cancellation;

use App\Domain\Booking\Booking;
use App\Domain\Shared\Money;
use DateTimeImmutable;

/**
 * Extension point for cancellation fees per plan (D79). The booking has not started
 * at $at: the use case checks too_late before asking for the fee.
 */
interface CancellationPolicy
{
    public function fee(Booking $booking, DateTimeImmutable $at): Money;
}
