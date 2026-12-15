<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exception;

use App\Domain\Booking\BookingError;
use App\Domain\Booking\BookingId;
use App\Domain\Shared\Exception\DomainRuleViolation;
use App\Domain\Shared\Exception\ErrorCode;
use Override;

final class PaymentRejected extends DomainRuleViolation
{
    public static function forBooking(BookingId $id): self
    {
        return new self(sprintf('The payment of booking "%s" was rejected.', $id->toString()));
    }

    #[Override]
    public function errorCode(): ErrorCode
    {
        return BookingError::PaymentRejected;
    }
}
