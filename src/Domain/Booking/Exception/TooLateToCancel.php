<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exception;

use App\Domain\Booking\BookingError;
use App\Domain\Booking\BookingId;
use App\Domain\Shared\Exception\DomainRuleViolation;
use App\Domain\Shared\Exception\ErrorCode;
use Override;

final class TooLateToCancel extends DomainRuleViolation
{
    public static function withId(BookingId $id): self
    {
        return new self(sprintf('Booking "%s" has already started and can no longer be cancelled.', $id->toString()));
    }

    #[Override]
    public function errorCode(): ErrorCode
    {
        return BookingError::TooLate;
    }
}
