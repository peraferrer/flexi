<?php

declare(strict_types=1);

namespace App\Application\Booking;

/**
 * Carries raw input on purpose: the moment is parsed inside CancelBooking so that
 * errors surface in the order the spec defines (D75).
 */
final readonly class CancelBookingCommand
{
    public function __construct(
        public string $bookingId,
        public string $at,
    ) {}
}
