<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exception;

use App\Domain\Booking\BookingError;
use App\Domain\Shared\Exception\DomainRuleViolation;
use App\Domain\Shared\Exception\ErrorCode;
use Override;

final class InvalidTime extends DomainRuleViolation
{
    public static function because(string $reason): self
    {
        return new self("Invalid booking time: {$reason}.");
    }

    #[Override]
    public function errorCode(): ErrorCode
    {
        return BookingError::InvalidTime;
    }
}
