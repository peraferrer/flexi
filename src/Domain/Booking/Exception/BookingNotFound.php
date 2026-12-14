<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exception;

use App\Domain\Booking\BookingError;
use App\Domain\Shared\Exception\DomainRuleViolation;
use App\Domain\Shared\Exception\ErrorCode;
use Override;

final class BookingNotFound extends DomainRuleViolation
{
    /**
     * Takes the raw id: a blank id is not a valid identifier, yet "not found" is true (D62).
     */
    public static function withId(string $id): self
    {
        return new self(sprintf('Booking "%s" does not exist.', $id));
    }

    #[Override]
    public function errorCode(): ErrorCode
    {
        return BookingError::NotFound;
    }
}
