<?php

declare(strict_types=1);

use App\Domain\Customer\Exception\UnknownPlan;
use App\Domain\Customer\PlanCode;
use App\Domain\Plan\PlanCatalog;
use App\Infrastructure\Catalog\InMemoryPlanCatalog;

it('implements the domain PlanCatalog port', function (): void {
    expect(new InMemoryPlanCatalog)->toBeInstanceOf(PlanCatalog::class);
});

it('knows the plans it was registered with', function (): void {
    $catalog = planCatalog('basic', 'pro');

    expect($catalog->has(PlanCode::fromString('basic')))->toBeTrue()
        ->and($catalog->has(PlanCode::fromString('pro')))->toBeTrue()
        ->and($catalog->has(PlanCode::fromString('enterprise')))->toBeFalse()
        ->and($catalog->has(PlanCode::fromString('PRO')))->toBeFalse();
});

it('returns a registered plan by code (registry, D79)', function (): void {
    $pro = plan('pro');

    expect(planCatalog('basic', $pro)->get(PlanCode::fromString('pro')))->toBe($pro);
});

it('rejects getting a plan that is not registered', function (): void {
    planCatalog('basic')->get(PlanCode::fromString('gold'));
})->throws(UnknownPlan::class);

it('knows no plans when empty', function (): void {
    expect((new InMemoryPlanCatalog)->has(PlanCode::fromString('basic')))->toBeFalse();
});
