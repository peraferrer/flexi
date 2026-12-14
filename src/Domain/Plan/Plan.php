<?php

declare(strict_types=1);

namespace App\Domain\Plan;

use App\Domain\Customer\PlanCode;
use App\Domain\Plan\Cancellation\CancellationPolicy;
use App\Domain\Plan\Pricing\PricingPolicy;

/**
 * A plan is a composition of parametrized strategies (D79): adding a plan means
 * registering a new combination, never modifying an existing one.
 */
final readonly class Plan
{
    public function __construct(
        private PlanCode $code,
        private PricingPolicy $pricing,
        private CancellationPolicy $cancellation,
    ) {}

    public function code(): PlanCode
    {
        return $this->code;
    }

    public function pricing(): PricingPolicy
    {
        return $this->pricing;
    }

    public function cancellation(): CancellationPolicy
    {
        return $this->cancellation;
    }
}
