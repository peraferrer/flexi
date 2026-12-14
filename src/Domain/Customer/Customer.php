<?php

declare(strict_types=1);

namespace App\Domain\Customer;

final readonly class Customer
{
    private function __construct(
        private CustomerId $id,
        private PlanCode $plan,
    ) {}

    /**
     * The plan must already be validated against the PlanCatalog by the caller.
     */
    public static function register(CustomerId $id, PlanCode $plan): self
    {
        return new self($id, $plan);
    }

    public function id(): CustomerId
    {
        return $this->id;
    }

    public function plan(): PlanCode
    {
        return $this->plan;
    }
}
