<?php

declare(strict_types=1);

use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\Customer;
use App\Domain\Customer\CustomerId;
use App\Domain\Customer\PlanCode;
use App\Domain\Plan\Pricing\PercentageDiscount;
use App\Domain\Plan\Pricing\PricingPolicy;
use App\Domain\Room\Capacity;
use App\Domain\Room\Room;
use App\Domain\Room\RoomId;
use App\Domain\Shared\Money;

it('is a pricing policy', function (): void {
    expect(new PercentageDiscount(15))->toBeInstanceOf(PricingPolicy::class);
});

it('charges the list price minus the rounded percentage, with no included hours', function (string $rate, string $start, string $end, string $expected): void {
    $room = Room::register(RoomId::fromString('A'), Capacity::of(6), Money::fromString($rate));
    $customer = Customer::register(CustomerId::fromString('c1'), PlanCode::fromString('pro'));

    $quote = (new PercentageDiscount(15))->price($room, $customer, TimeSlot::fromStrings($start, $end));

    expect($quote->price->toString())->toBe($expected)
        ->and($quote->includedHalfHours)->toBe(0);
})->with([
    'spec: 33.30 - 15 % = 28.30' => ['22.20', '2026-03-02 09:00', '2026-03-02 10:30', '28.30'],
    '40.00 - 15 % = 34.00' => ['20.00', '2026-03-02 09:00', '2026-03-02 11:00', '34.00'],
]);

it('rejects percentages outside 0..100', function (int $percent): void {
    new PercentageDiscount($percent);
})->throws(InvalidArgumentException::class)->with([-1, 101]);
