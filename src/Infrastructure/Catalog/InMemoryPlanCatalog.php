<?php

declare(strict_types=1);

namespace App\Infrastructure\Catalog;

use App\Domain\Customer\PlanCatalog;
use App\Domain\Customer\PlanCode;
use Override;

final readonly class InMemoryPlanCatalog implements PlanCatalog
{
    /** @var list<PlanCode> */
    private array $plans;

    public function __construct(PlanCode ...$plans)
    {
        $this->plans = array_values($plans);
    }

    #[Override]
    public function has(PlanCode $plan): bool
    {
        foreach ($this->plans as $registered) {
            if ($registered->equals($plan)) {
                return true;
            }
        }

        return false;
    }
}
