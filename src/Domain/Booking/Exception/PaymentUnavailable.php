<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exception;

use App\Domain\Booking\BookingError;
use App\Domain\Booking\BookingId;
use App\Domain\Shared\Exception\DomainRuleViolation;
use App\Domain\Shared\Exception\ErrorCode;
use Override;

final class PaymentUnavailable extends DomainRuleViolation
{
    public static function forBooking(BookingId $id): self
    {
        return new self(sprintf('The payment gateway did not answer in time for booking "%s".', $id->toString()));
    }

    #[Override]
    public function errorCode(): ErrorCode
    {
        return BookingError::PaymentUnavailable;
    }
}
