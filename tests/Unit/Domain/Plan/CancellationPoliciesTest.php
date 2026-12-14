<?php

declare(strict_types=1);

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingDateTime;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\CustomerId;
use App\Domain\Plan\Cancellation\CancellationPolicy;
use App\Domain\Plan\Cancellation\NoFee;
use App\Domain\Plan\Cancellation\NoticeBasedFee;
use App\Domain\Room\RoomId;
use App\Domain\Shared\Money;

/*
| Spec: basic 0 with >= 24 h notice, else 50 % of the price; pro 0 with >= 2 h,
| else 25 %; enterprise always 0. Rounded half up. Booking starts 2026-03-02 09:00.
*/

function bookingPriced(string $price): Booking
{
    return Booking::confirm(
        BookingId::fromString('b1'),
        RoomId::fromString('A'),
        CustomerId::fromString('c1'),
        TimeSlot::fromStrings('2026-03-02 09:00', '2026-03-02 11:00'),
        2,
        Money::fromString($price),
    );
}

describe('NoticeBasedFee', function (): void {
    it('is a cancellation policy', function (): void {
        expect(new NoticeBasedFee(24, 50))->toBeInstanceOf(CancellationPolicy::class);
    });

    it('charges nothing with enough notice and a percentage otherwise', function (int $hours, int $percent, string $at, string $expected): void {
        expect((new NoticeBasedFee($hours, $percent))->fee(bookingPriced('40.00'), BookingDateTime::parse($at))->toString())
            ->toBe($expected);
    })->with([
        'basic: exactly 24 h -> free' => [24, 50, '2026-03-01 09:00', '0.00'],
        'basic: more than 24 h -> free' => [24, 50, '2026-02-20 10:00', '0.00'],
        'basic: 23:59 h -> 50 %' => [24, 50, '2026-03-01 09:01', '20.00'],
        'basic: a minute before -> 50 %' => [24, 50, '2026-03-02 08:59', '20.00'],
        'pro: exactly 2 h -> free' => [2, 25, '2026-03-02 07:00', '0.00'],
        'pro: 1:59 h -> 25 %' => [2, 25, '2026-03-02 07:01', '10.00'],
    ]);

    it('rounds the fee half up', function (): void {
        // 25 % of 0.10 = 0.025 -> 0.03
        expect((new NoticeBasedFee(2, 25))->fee(bookingPriced('0.10'), BookingDateTime::parse('2026-03-02 08:00'))->toString())
            ->toBe('0.03');
    });

    it('rejects negative notice or invalid percentages', function (int $hours, int $percent): void {
        new NoticeBasedFee($hours, $percent);
    })->throws(InvalidArgumentException::class)->with([
        'negative hours' => [-1, 50],
        'negative percent' => [24, -1],
        'percent over 100' => [24, 101],
    ]);
});

describe('NoFee', function (): void {
    it('never charges (enterprise)', function (string $at): void {
        expect((new NoFee)->fee(bookingPriced('40.00'), BookingDateTime::parse($at))->toString())->toBe('0.00');
    })->with(['2026-02-01 09:00', '2026-03-02 08:59']);
});
