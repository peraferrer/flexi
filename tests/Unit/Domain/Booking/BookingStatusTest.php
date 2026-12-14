<?php

declare(strict_types=1);

use App\Domain\Booking\BookingStatus;

it('lets only confirmed bookings be cancelled (D76)', function (string $status, bool $expected): void {
    expect(BookingStatus::from($status)->canBeCancelled())->toBe($expected);
})->with([
    'confirmed' => ['confirmed', true],
    'cancelled' => ['cancelled', false],
]);

it('frees the slot and the included hours once cancelled', function (string $status, bool $expected): void {
    expect(BookingStatus::from($status)->occupiesSlot())->toBe($expected);
})->with([
    'confirmed' => ['confirmed', true],
    'cancelled' => ['cancelled', false],
]);

it('exposes the spec status values', function (): void {
    expect(BookingStatus::Confirmed->value)->toBe('confirmed')
        ->and(BookingStatus::Cancelled->value)->toBe('cancelled');
});
