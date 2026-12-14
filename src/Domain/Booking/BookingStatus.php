<?php

declare(strict_types=1);

namespace App\Domain\Booking;

enum BookingStatus: string
{
    case Confirmed = 'confirmed';
}
