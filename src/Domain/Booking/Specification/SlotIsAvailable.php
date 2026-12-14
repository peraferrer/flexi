<?php

declare(strict_types=1);

namespace App\Domain\Booking\Specification;

use App\Domain\Booking\BookingRepository;
use App\Domain\Booking\TimeSlot;
use App\Domain\Room\RoomId;

/**
 * A room is available for a slot when none of its active bookings overlaps it
 * (D32, D57): cancelled bookings free their slot.
 */
final readonly class SlotIsAvailable
{
    public function __construct(private BookingRepository $bookings) {}

    public function isSatisfiedBy(RoomId $room, TimeSlot $slot): bool
    {
        foreach ($this->bookings->forRoom($room) as $booking) {
            if ($booking->isActive() && $booking->slot()->overlaps($slot)) {
                return false;
            }
        }

        return true;
    }
}
