<?php

declare(strict_types=1);

namespace App\Domain\Plan\Cancellation;

use App\Domain\Booking\Booking;
use App\Domain\Shared\Money;
use DateTimeImmutable;
use InvalidArgumentException;
use Override;

/**
 * Free with at least N hours of notice; otherwise a percentage of the price, rounded
 * half up (e.g. basic: 24 h / 50 %, pro: 2 h / 25 %).
 */
final readonly class NoticeBasedFee implements CancellationPolicy
{
    public function __construct(
        private int $freeNoticeHours,
        private int $feePercent,
    ) {
        if ($freeNoticeHours < 0) {
            throw new InvalidArgumentException("Notice hours cannot be negative, got {$freeNoticeHours}.");
        }

        if ($feePercent < 0 || $feePercent > 100) {
            throw new InvalidArgumentException("Fee must be between 0 and 100, got {$feePercent}.");
        }
    }

    #[Override]
    public function fee(Booking $booking, DateTimeImmutable $at): Money
    {
        // Timestamps are UTC wall-clock values (D48): the difference has no DST jumps.
        $noticeMinutes = intdiv($booking->slot()->start()->getTimestamp() - $at->getTimestamp(), 60);

        return $noticeMinutes >= $this->freeNoticeHours * 60
            ? Money::zero()
            : $booking->price()->percentage($this->feePercent);
    }
}
