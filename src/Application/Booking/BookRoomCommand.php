<?php

declare(strict_types=1);

namespace App\Application\Booking;

/**
 * Carries raw input on purpose: value objects are built inside BookRoom so that
 * errors surface in the order the spec defines.
 */
final readonly class BookRoomCommand
{
    public function __construct(
        public string $bookingId,
        public string $roomId,
        public string $customerId,
        public string $start,
        public string $end,
        public int $people,
    ) {}
}
