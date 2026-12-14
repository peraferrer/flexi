<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exception;

use App\Domain\Booking\BookingError;
use App\Domain\Booking\BookingId;
use App\Domain\Shared\Exception\DomainRuleViolation;
use App\Domain\Shared\Exception\ErrorCode;
use Override;

final class DuplicateBookingId extends DomainRuleViolation
{
    public static function withId(BookingId $id): self
    {
        return new self(sprintf('Booking "%s" already exists.', $id->toString()));
    }

    #[Override]
    public function errorCode(): ErrorCode
    {
        return BookingError::DuplicateId;
    }
}
