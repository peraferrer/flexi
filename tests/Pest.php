<?php

declare(strict_types=1);

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\CustomerId;
use App\Domain\Customer\PlanCode;
use App\Domain\Plan\Cancellation\CancellationPolicy;
use App\Domain\Plan\Cancellation\NoFee;
use App\Domain\Plan\Plan;
use App\Domain\Plan\Pricing\ListPrice;
use App\Domain\Plan\Pricing\PricingPolicy;
use App\Domain\Room\RoomId;
use App\Domain\Shared\Money;
use App\Infrastructure\Catalog\InMemoryPlanCatalog;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature (smoke) tests boot the Laravel application. Unit tests run on plain
| PHPUnit: domain and application code must not need the framework.
|
*/

pest()->extend(Tests\TestCase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Shared test helpers
|--------------------------------------------------------------------------
*/

function bookingFor(string $id, string $room, string $start = '2026-03-02 09:00', string $end = '2026-03-02 11:00'): Booking
{
    return Booking::confirm(
        BookingId::fromString($id),
        RoomId::fromString($room),
        CustomerId::fromString('c1'),
        TimeSlot::fromStrings($start, $end),
        2,
        Money::fromString('40.00'),
    );
}

function bookingOf(string $id, string $customer, string $price): Booking
{
    return Booking::confirm(
        BookingId::fromString($id),
        RoomId::fromString('A'),
        CustomerId::fromString($customer),
        TimeSlot::fromStrings('2026-03-02 09:00', '2026-03-02 11:00'),
        2,
        Money::fromString($price),
    );
}

function plan(string $code, ?PricingPolicy $pricing = null, ?CancellationPolicy $cancellation = null): Plan
{
    return new Plan(PlanCode::fromString($code), $pricing ?? new ListPrice, $cancellation ?? new NoFee);
}

/**
 * Catalog where every plan charges the list price, unless given explicit plans.
 */
function planCatalog(string|Plan ...$plans): InMemoryPlanCatalog
{
    return new InMemoryPlanCatalog(...array_map(
        static fn (string|Plan $plan): Plan => $plan instanceof Plan ? $plan : plan($plan),
        $plans,
    ));
}
