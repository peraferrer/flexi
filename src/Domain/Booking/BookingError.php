<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Domain\Shared\Exception\ErrorCode;
use Override;

/**
 * Error codes owned by the Booking module.
 */
enum BookingError: string implements ErrorCode
{
    case DuplicateId = 'duplicate_id';
    case InvalidTime = 'invalid_time';
    case Overlap = 'overlap';
    case NotFound = 'booking_not_found';
    case AlreadyCancelled = 'already_cancelled';
    case TooLate = 'too_late';
    case InvalidState = 'invalid_state';
    case PaymentRejected = 'payment_rejected';
    case PaymentUnavailable = 'payment_unavailable';

    #[Override]
    public function code(): string
    {
        return $this->value;
    }
}
