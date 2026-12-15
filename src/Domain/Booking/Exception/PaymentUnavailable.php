<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exception;

use App\Domain\Booking\BookingError;
use App\Domain\Booking\PaymentReference;
use App\Domain\Shared\Exception\DomainRuleViolation;
use App\Domain\Shared\Exception\ErrorCode;
use Override;

final class PaymentUnavailable extends DomainRuleViolation
{
    public static function withReference(PaymentReference $reference): self
    {
        return new self(sprintf('The outcome of payment "%s" is unknown: the gateway did not answer in time or answered without a transaction.', $reference->toString()));
    }

    #[Override]
    public function errorCode(): ErrorCode
    {
        return BookingError::PaymentUnavailable;
    }
}
