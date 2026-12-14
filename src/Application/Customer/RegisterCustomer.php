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

        // An empty plan is not in any catalog: it is unknown, not corrupt input.
        if ($command->plan === '' || ! $this->plans->has(PlanCode::fromString($command->plan))) {
            throw UnknownPlan::withCode($command->plan);
        }

        $plan = PlanCode::fromString($command->plan);

        $this->customers->save(Customer::register($id, $plan));
    }
}
