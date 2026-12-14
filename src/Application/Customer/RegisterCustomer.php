<?php

declare(strict_types=1);

namespace App\Application\Customer;

use App\Domain\Customer\Customer;
use App\Domain\Customer\CustomerId;
use App\Domain\Customer\CustomerRepository;
use App\Domain\Customer\Exception\CustomerAlreadyExists;
use App\Domain\Customer\Exception\UnknownPlan;
use App\Domain\Customer\PlanCatalog;
use App\Domain\Customer\PlanCode;

final readonly class RegisterCustomer
{
    public function __construct(
        private CustomerRepository $customers,
        private PlanCatalog $plans,
    ) {}

    /**
     * Rules in order: duplicate id, then unknown plan (D43).
     *
     * @throws CustomerAlreadyExists
     * @throws UnknownPlan
     */
    public function handle(RegisterCustomerCommand $command): void
    {
        $id = CustomerId::fromString($command->customerId);

        if ($this->customers->find($id) instanceof Customer) {
            throw CustomerAlreadyExists::withId($id);
        }

        $plan = PlanCode::fromString($command->plan);

        if (! $this->plans->has($plan)) {
            throw UnknownPlan::withCode($plan);
        }

        $this->customers->save(Customer::register($id, $plan));
    }
}
