<?php

declare(strict_types=1);

namespace App\Domain\Booking;

/**
 * Enum with transition rules instead of the State pattern (D76): the only behaviour per
 * state is allowing an action or not, which reads best as one table.
 */
enum BookingStatus: string
{
    case Confirmed = 'confirmed';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    /**
     * A paid booking can still be cancelled with step 2 rules (refunds are out of scope).
     */
    public function canBeCancelled(): bool
    {
        return match ($this) {
            self::Confirmed, self::Paid => true,
            self::Cancelled => false,
        };
    }

    public function canBePaid(): bool
    {
        return match ($this) {
            self::Confirmed => true,
            self::Paid, self::Cancelled => false,
        };
    }

    /**
     * Whether the booking blocks its slot and counts towards included hours.
     */
    public function occupiesSlot(): bool
    {
        return match ($this) {
            self::Confirmed, self::Paid => true,
            self::Cancelled => false,
        };
    }
}
