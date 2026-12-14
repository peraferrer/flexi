<?php

declare(strict_types=1);

namespace App\Domain\Customer\Exception;

use App\Domain\Customer\CustomerError;
use App\Domain\Shared\Exception\DomainRuleViolation;
use App\Domain\Shared\Exception\ErrorCode;
use Override;

final class UnknownPlan extends DomainRuleViolation
{
    /**
     * Takes the raw code: an empty plan is not a valid PlanCode, yet "unknown" is true.
     */
    public static function withCode(string $plan): self
    {
        return new self(sprintf('Plan "%s" is not offered.', $plan));
    }

    #[Override]
    public function errorCode(): ErrorCode
    {
        return CustomerError::UnknownPlan;
    }
}
