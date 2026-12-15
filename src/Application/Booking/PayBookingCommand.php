<?php

declare(strict_types=1);

namespace App\Application\Booking;

final readonly class PayBookingCommand
{
    public function __construct(public string $bookingId) {}
}
