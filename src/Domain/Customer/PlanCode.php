<?php

declare(strict_types=1);

namespace App\Domain\Customer;

use App\Domain\Shared\StringIdentifier;

/**
 * Code of a customer plan (basic, pro, …). Whether it exists is decided by the PlanCatalog.
 */
final readonly class PlanCode
{
    use StringIdentifier;
}
