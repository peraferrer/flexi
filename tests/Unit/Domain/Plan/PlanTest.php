<?php

declare(strict_types=1);

use App\Domain\Customer\PlanCode;
use App\Domain\Plan\Cancellation\NoFee;
use App\Domain\Plan\Cancellation\NoticeBasedFee;
use App\Domain\Plan\Plan;
use App\Domain\Plan\Pricing\ListPrice;

it('combines a plan code with its pricing and cancellation strategies (D79)', function (): void {
    $plan = new Plan(PlanCode::fromString('basic'), new ListPrice, new NoticeBasedFee(24, 50));

    expect($plan->code()->toString())->toBe('basic')
        ->and($plan->pricing())->toBeInstanceOf(ListPrice::class)
        ->and($plan->cancellation())->toBeInstanceOf(NoticeBasedFee::class);
});

it('test helper defaults to list price and no cancellation fee', function (): void {
    expect(plan('x')->cancellation())->toBeInstanceOf(NoFee::class);
});
