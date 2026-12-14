<?php

declare(strict_types=1);

namespace App\Domain\Booking\Event;

use App\Domain\Booking\BookingId;
use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\CustomerId;
use App\Domain\Room\RoomId;
use App\Domain\Shared\DomainEvent;
use App\Domain\Shared\Money;

/**
 * No occurredAt timestamp: the spec has no clock (D53).
 */
final readonly class BookingConfirmed implements DomainEvent
{
    public function __construct(
        public BookingId $bookingId,
        public RoomId $roomId,
        public CustomerId $customerId,
        public TimeSlot $slot,
        public Money $price,
    ) {}
}
