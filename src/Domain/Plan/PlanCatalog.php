<?php

declare(strict_types=1);

namespace App\Domain\Plan;

use App\Domain\Customer\PlanCode;

/**
 * Plans the business offers. New plans are registered, not coded into existing
 * classes, so adding one never modifies the others (D40, Open/Closed).
 */
interface PlanCatalog
{
    public function has(PlanCode $plan): bool;
}
