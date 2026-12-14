<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Customer\Customer;
use App\Domain\Customer\CustomerId;
use App\Domain\Customer\CustomerRepository;
use Override;

final class InMemoryCustomerRepository implements CustomerRepository
{
    /** @var array<string, Customer> */
    private array $items = [];

    #[Override]
    public function find(CustomerId $id): ?Customer
    {
        return $this->items[$id->toString()] ?? null;
    }

    #[Override]
    public function save(Customer $customer): void
    {
        $this->items[$customer->id()->toString()] = $customer;
    }
}
