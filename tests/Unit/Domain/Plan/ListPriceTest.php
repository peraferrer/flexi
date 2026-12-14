<?php

declare(strict_types=1);

use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\Customer;
use App\Domain\Customer\CustomerId;
use App\Domain\Customer\PlanCode;
use App\Domain\Plan\Pricing\ListPrice;
use App\Domain\Plan\Pricing\PricingPolicy;
use App\Domain\Room\Capacity;
use App\Domain\Room\Room;
use App\Domain\Room\RoomId;
use App\Domain\Shared\Money;

it('is a pricing policy', function (): void {
    expect(new ListPrice)->toBeInstanceOf(PricingPolicy::class);
});

it('charges hourly rate times hours, half hours included, rounded half up', function (string $rate, string $start, string $end, string $expected): void {
    $room = Room::register(RoomId::fromString('A'), Capacity::of(6), Money::fromString($rate));
    $customer = Customer::register(CustomerId::fromString('c1'), PlanCode::fromString('basic'));

    $quote = (new ListPrice)->price($room, $customer, TimeSlot::fromStrings($start, $end));

    expect($quote->price->toString())->toBe($expected)
        ->and($quote->includedHalfHours)->toBe(0);
})->with([
    'spec: 20.00 x 2 h' => ['20.00', '2026-03-02 09:00', '2026-03-02 11:00', '40.00'],
    'spec: 20.00 x 1.5 h' => ['20.00', '2026-03-02 11:00', '2026-03-02 12:30', '30.00'],
    'spec: 1.15 x 1.5 h' => ['1.15', '2026-03-02 09:00', '2026-03-02 10:30', '1.73'],
    '8 h maximum' => ['20.00', '2026-03-02 08:00', '2026-03-02 16:00', '160.00'],
]);
