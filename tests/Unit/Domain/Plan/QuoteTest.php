<?php

declare(strict_types=1);

use App\Domain\Plan\Pricing\Quote;
use App\Domain\Shared\Money;

it('carries the price and the included half hours it consumed (D78)', function (): void {
    $quote = new Quote(Money::fromString('36.00'), 2);

    expect($quote->price->toString())->toBe('36.00')
        ->and($quote->includedHalfHours)->toBe(2);
});

it('defaults to no included hours', function (): void {
    expect((new Quote(Money::fromString('40.00')))->includedHalfHours)->toBe(0);
});

it('rejects negative included half hours', function (): void {
    new Quote(Money::zero(), -1);
})->throws(InvalidArgumentException::class);
