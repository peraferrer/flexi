<?php

declare(strict_types=1);

namespace App\Domain\Booking\Event;

use App\Domain\Booking\BookingId;
use App\Domain\Customer\CustomerId;
use App\Domain\Shared\DomainEvent;
use App\Domain\Shared\Money;

/**
 * No occurredAt timestamp, as BookingConfirmed (D53).
 */
final readonly class BookingCancelled implements DomainEvent
{
    public function __construct(
        public BookingId $bookingId,
        public CustomerId $customerId,
        public Money $fee,
    ) {}
}
