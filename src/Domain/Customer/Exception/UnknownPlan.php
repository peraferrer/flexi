<?php

declare(strict_types=1);

namespace App\Domain\Customer\Exception;

use App\Domain\Customer\CustomerError;
use App\Domain\Customer\PlanCode;
use App\Domain\Shared\Exception\DomainRuleViolation;
use App\Domain\Shared\Exception\ErrorCode;
use Override;

final class UnknownPlan extends DomainRuleViolation
{
    public static function withCode(PlanCode $plan): self
    {
        return new self(sprintf('Plan "%s" is not offered.', $plan->toString()));
    }

    #[Override]
    public function errorCode(): ErrorCode
    {
        return CustomerError::UnknownPlan;
    }
}
