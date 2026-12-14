<?php

declare(strict_types=1);

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingDateTime;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\Customer;
use App\Domain\Customer\CustomerId;
use App\Domain\Customer\PlanCode;
use App\Domain\Plan\Pricing\IncludedHours;
use App\Domain\Plan\Pricing\PricingPolicy;
use App\Domain\Plan\Pricing\Quote;
use App\Domain\Room\Capacity;
use App\Domain\Room\Room;
use App\Domain\Room\RoomId;
use App\Domain\Shared\Money;
use App\Infrastructure\Persistence\InMemoryBookingRepository;

/*
| Enterprise: 10 h included per calendar month (month of the start date), consumed by
| half hour (D72); excess = rate x excess hours, rounded, minus 10 %. Usage is derived
| from the included half hours stored in the customer's bookings (D77).
*/

beforeEach(function (): void {
    $this->bookings = new InMemoryBookingRepository;
    $this->policy = new IncludedHours($this->bookings, 10, 10);
    $this->room = Room::register(RoomId::fromString('A'), Capacity::of(6), Money::fromString('20.00'));
    $this->customer = Customer::register(CustomerId::fromString('e1'), PlanCode::fromString('enterprise'));
});

/**
 * Stores a booking that already consumed the given included half hours.
 */
function consumed(InMemoryBookingRepository $bookings, string $id, int $halfHours, string $day = '2026-03-02', string $customer = 'e1'): void
{
    $bookings->save(Booking::confirm(
        BookingId::fromString($id),
        RoomId::fromString('A'),
        CustomerId::fromString($customer),
        TimeSlot::fromStrings("{$day} 08:00", "{$day} 09:00"),
        2,
        Money::zero(),
        $halfHours,
    ));
}

function quoteFor(object $test, string $start, string $end): Quote
{
    return $test->policy->price($test->room, $test->customer, TimeSlot::fromStrings($start, $end));
}

it('is a pricing policy', function (): void {
    expect($this->policy)->toBeInstanceOf(PricingPolicy::class);
});

it('covers a booking fully with included hours when the month is unused', function (): void {
    $quote = quoteFor($this, '2026-03-10 09:00', '2026-03-10 12:00');

    expect($quote->price->toString())->toBe('0.00')
        ->and($quote->includedHalfHours)->toBe(6);
});

it('spec: with 9 h used, 3 h more = 1 h included + 2 h charged with 10 % off = 36.00', function (): void {
    consumed($this->bookings, 'x1', 18);

    $quote = quoteFor($this, '2026-03-10 09:00', '2026-03-10 12:00');

    expect($quote->price->toString())->toBe('36.00')
        ->and($quote->includedHalfHours)->toBe(2);
});

it('consumes by half hour: with 9.5 h used, 1 h = half included + half charged (D72)', function (): void {
    consumed($this->bookings, 'x1', 19);

    $quote = quoteFor($this, '2026-03-10 09:00', '2026-03-10 10:00');

    expect($quote->price->toString())->toBe('9.00')
        ->and($quote->includedHalfHours)->toBe(1);
});

it('charges everything with the discount once the 10 h are used', function (): void {
    consumed($this->bookings, 'x1', 12);
    consumed($this->bookings, 'x2', 8);

    $quote = quoteFor($this, '2026-03-10 09:00', '2026-03-10 11:00');

    expect($quote->price->toString())->toBe('36.00')
        ->and($quote->includedHalfHours)->toBe(0);
});

it('rounds the excess half up before the discount', function (): void {
    $room = Room::register(RoomId::fromString('B'), Capacity::of(6), Money::fromString('1.15'));
    consumed($this->bookings, 'x1', 20);

    $quote = $this->policy->price($room, $this->customer, TimeSlot::fromStrings('2026-03-10 09:00', '2026-03-10 10:30'));

    // 1.15 x 1.5 = 1.725 -> 1.73; 10 % = 0.173 -> 0.17; 1.73 - 0.17 = 1.56
    expect($quote->price->toString())->toBe('1.56');
});

it('starts a fresh allowance in the next calendar month', function (): void {
    consumed($this->bookings, 'x1', 20, '2026-03-31');

    $quote = quoteFor($this, '2026-04-01 09:00', '2026-04-01 12:00');

    expect($quote->price->toString())->toBe('0.00')
        ->and($quote->includedHalfHours)->toBe(6);
});

it('ignores the same month of another year', function (): void {
    consumed($this->bookings, 'x1', 20, '2025-03-10');

    expect(quoteFor($this, '2026-03-10 09:00', '2026-03-10 10:00')->includedHalfHours)->toBe(2);
});

it('does not count other customers\' usage', function (): void {
    consumed($this->bookings, 'x1', 20, customer: 'e2');

    expect(quoteFor($this, '2026-03-10 09:00', '2026-03-10 10:00')->includedHalfHours)->toBe(2);
});

it('does not count cancelled bookings: cancelling gives the hours back (D77)', function (): void {
    consumed($this->bookings, 'x1', 20);
    $this->bookings->find(BookingId::fromString('x1'))?->cancel(BookingDateTime::parse('2026-03-01 09:00'), Money::zero());

    expect(quoteFor($this, '2026-03-10 09:00', '2026-03-10 10:00')->includedHalfHours)->toBe(2);
});

it('rejects negative included hours or invalid discounts', function (int $hours, int $percent): void {
    new IncludedHours(new InMemoryBookingRepository, $hours, $percent);
})->throws(InvalidArgumentException::class)->with([
    'negative hours' => [-1, 10],
    'negative percent' => [10, -1],
    'percent over 100' => [10, 101],
]);
