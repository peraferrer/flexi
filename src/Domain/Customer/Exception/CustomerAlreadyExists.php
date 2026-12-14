<?php

declare(strict_types=1);

namespace App\Domain\Customer\Exception;

use App\Domain\Customer\CustomerError;
use App\Domain\Customer\CustomerId;
use App\Domain\Shared\Exception\DomainRuleViolation;
use App\Domain\Shared\Exception\ErrorCode;
use Override;

final class CustomerAlreadyExists extends DomainRuleViolation
{
    public static function withId(CustomerId $id): self
    {
        return new self(sprintf('Customer "%s" already exists.', $id->toString()));
    }

    #[Override]
    public function errorCode(): ErrorCode
    {
        return CustomerError::DuplicateId;
    }
}
