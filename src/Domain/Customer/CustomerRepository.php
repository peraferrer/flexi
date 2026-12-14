<?php

declare(strict_types=1);

namespace App\Domain\Customer;

/**
 * Persistence port for Customer (D34, D36). Returns null when absent: deciding whether
 * that is an error belongs to the use case (D56).
 */
interface CustomerRepository
{
    public function find(CustomerId $id): ?Customer;

    public function save(Customer $customer): void;
}
