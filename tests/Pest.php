<?php

declare(strict_types=1);

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\CustomerId;
use App\Domain\Room\RoomId;
use App\Domain\Shared\Money;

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
