<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Domain\Shared\StringIdentifier;

/**
 * Identifies a booking. Assigned by the client, hence the duplicate_id rule.
 */
final readonly class BookingId
{
    use StringIdentifier;
}
