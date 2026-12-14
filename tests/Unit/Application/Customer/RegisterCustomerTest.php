<?php

declare(strict_types=1);

use App\Application\Customer\RegisterCustomer;
use App\Application\Customer\RegisterCustomerCommand;
use App\Domain\Customer\CustomerId;
use App\Domain\Customer\Exception\CustomerAlreadyExists;
use App\Domain\Customer\Exception\UnknownPlan;
use App\Domain\Customer\PlanCode;
use App\Infrastructure\Catalog\InMemoryPlanCatalog;
use App\Infrastructure\Persistence\InMemoryCustomerRepository;

beforeEach(function (): void {
    $this->customers = new InMemoryCustomerRepository;
    $this->registerCustomer = new RegisterCustomer(
        $this->customers,
        new InMemoryPlanCatalog(PlanCode::fromString('basic'), PlanCode::fromString('pro')),
    );
});

it('registers a customer with an offered plan', function (): void {
    $this->registerCustomer->handle(new RegisterCustomerCommand('c1', 'pro'));

    expect($this->customers->find(CustomerId::fromString('c1'))?->plan()->toString())->toBe('pro');
});

it('rejects a plan that is not in the catalog', function (): void {
    $this->registerCustomer->handle(new RegisterCustomerCommand('c1', 'gold'));
})->throws(UnknownPlan::class);

it('rejects a duplicate id before checking the plan (D43)', function (): void {
    $this->registerCustomer->handle(new RegisterCustomerCommand('c1', 'basic'));

    $this->registerCustomer->handle(new RegisterCustomerCommand('c1', 'gold'));
})->throws(CustomerAlreadyExists::class);

it('treats an empty plan as unknown (review #1)', function (): void {
    $this->registerCustomer->handle(new RegisterCustomerCommand('c1', ''));
})->throws(UnknownPlan::class);

it('rejects a blank customer id as corrupt input (D62, review #1)', function (): void {
    $this->registerCustomer->handle(new RegisterCustomerCommand('', 'basic'));
})->throws(InvalidArgumentException::class);
