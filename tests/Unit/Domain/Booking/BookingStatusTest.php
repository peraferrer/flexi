<?php

declare(strict_types=1);

use App\Domain\Booking\BookingStatus;

it('lets confirmed and paid bookings be cancelled (D76, step 3)', function (string $status, bool $expected): void {
    expect(BookingStatus::from($status)->canBeCancelled())->toBe($expected);
})->with([
    'confirmed' => ['confirmed', true],
    'paid' => ['paid', true],
    'cancelled' => ['cancelled', false],
]);

it('frees the slot and the included hours only once cancelled', function (string $status, bool $expected): void {
    expect(BookingStatus::from($status)->occupiesSlot())->toBe($expected);
})->with([
    'confirmed' => ['confirmed', true],
    'paid' => ['paid', true],
    'cancelled' => ['cancelled', false],
]);

it('lets only confirmed bookings be paid', function (string $status, bool $expected): void {
    expect(BookingStatus::from($status)->canBePaid())->toBe($expected);
})->with([
    'confirmed' => ['confirmed', true],
    'paid' => ['paid', false],
    'cancelled' => ['cancelled', false],
]);

it('exposes the spec status values', function (): void {
    expect(BookingStatus::Confirmed->value)->toBe('confirmed')
        ->and(BookingStatus::Cancelled->value)->toBe('cancelled')
        ->and(BookingStatus::from('paid')->value)->toBe('paid');
});
