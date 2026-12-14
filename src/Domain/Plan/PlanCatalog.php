<?php

declare(strict_types=1);

namespace App\Domain\Plan;

use App\Domain\Customer\Exception\UnknownPlan;
use App\Domain\Customer\PlanCode;

/**
 * Registry of the plans the business offers. New plans are registered, not coded into
 * existing classes, so adding one never modifies the others (D40, D79, Open/Closed).
 */
interface PlanCatalog
{
    public function has(PlanCode $plan): bool;

    /**
     * @throws UnknownPlan
     */
    public function get(PlanCode $plan): Plan;
}
