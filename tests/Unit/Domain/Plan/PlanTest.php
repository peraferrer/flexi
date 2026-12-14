<?php

declare(strict_types=1);

use App\Domain\Plan\Pricing\ListPrice;

it('combines a plan code with its pricing strategy (D79)', function (): void {
    $plan = plan('basic');

    expect($plan->code()->toString())->toBe('basic')
        ->and($plan->pricing())->toBeInstanceOf(ListPrice::class);
});
