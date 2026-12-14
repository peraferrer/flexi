<?php

declare(strict_types=1);

namespace App\Domain\Customer;

use App\Domain\Shared\Exception\ErrorCode;
use Override;

/**
 * Error codes owned by the Customer module.
 */
enum CustomerError: string implements ErrorCode
{
    case DuplicateId = 'duplicate_id';
    case NotFound = 'customer_not_found';
    case UnknownPlan = 'unknown_plan';

    #[Override]
    public function code(): string
    {
        return $this->value;
    }
}
