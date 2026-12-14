<?php

declare(strict_types=1);

use App\Domain\Customer\Customer;
use App\Domain\Customer\CustomerId;
use App\Domain\Customer\PlanCode;

it('is registered with its id and plan', function (): void {
    $customer = Customer::register(CustomerId::fromString('c1'), PlanCode::fromString('pro'));

    expect($customer->id()->toString())->toBe('c1')
        ->and($customer->plan()->toString())->toBe('pro');
});
