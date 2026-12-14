<?php

declare(strict_types=1);

namespace App\Application\Customer;

final readonly class RegisterCustomerCommand
{
    public function __construct(
        public string $customerId,
        public string $plan,
    ) {}
}
