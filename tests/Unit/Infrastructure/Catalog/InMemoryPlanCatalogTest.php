<?php

declare(strict_types=1);

use App\Domain\Customer\PlanCatalog;
use App\Domain\Customer\PlanCode;
use App\Infrastructure\Catalog\InMemoryPlanCatalog;

it('implements the domain PlanCatalog port', function (): void {
    expect(new InMemoryPlanCatalog)->toBeInstanceOf(PlanCatalog::class);
});

it('knows the plans it was registered with', function (): void {
    $catalog = new InMemoryPlanCatalog(PlanCode::fromString('basic'), PlanCode::fromString('pro'));

    expect($catalog->has(PlanCode::fromString('basic')))->toBeTrue()
        ->and($catalog->has(PlanCode::fromString('pro')))->toBeTrue()
        ->and($catalog->has(PlanCode::fromString('enterprise')))->toBeFalse()
        ->and($catalog->has(PlanCode::fromString('PRO')))->toBeFalse();
});

it('knows no plans when empty', function (): void {
    expect((new InMemoryPlanCatalog)->has(PlanCode::fromString('basic')))->toBeFalse();
});
