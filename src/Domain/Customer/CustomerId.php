<?php

declare(strict_types=1);

namespace App\Domain\Customer;

use App\Domain\Shared\StringIdentifier;

/**
 * Identifies a customer.
 */
final readonly class CustomerId
{
    use StringIdentifier;
}
