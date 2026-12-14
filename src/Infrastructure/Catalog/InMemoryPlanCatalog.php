<?php

declare(strict_types=1);

namespace App\Infrastructure\Catalog;

use App\Domain\Customer\Exception\UnknownPlan;
use App\Domain\Customer\PlanCode;
use App\Domain\Plan\Plan;
use App\Domain\Plan\PlanCatalog;
use Override;

final readonly class InMemoryPlanCatalog implements PlanCatalog
{
    /** @var list<Plan> */
    private array $plans;

    public function __construct(Plan ...$plans)
    {
        $this->plans = array_values($plans);
    }

    #[Override]
    public function has(PlanCode $plan): bool
    {
        return $this->find($plan) instanceof Plan;
    }

    #[Override]
    public function get(PlanCode $plan): Plan
    {
        return $this->find($plan) ?? throw UnknownPlan::withCode($plan->toString());
    }

    private function find(PlanCode $code): ?Plan
    {
        foreach ($this->plans as $plan) {
            if ($plan->code()->equals($code)) {
                return $plan;
            }
        }

        return null;
    }
}
