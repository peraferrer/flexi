<?php

declare(strict_types=1);

use App\Domain\Booking\BookingDateTime;
use App\Domain\Booking\Specification\SlotIsAvailable;
use App\Domain\Booking\TimeSlot;
use App\Domain\Room\RoomId;
use App\Domain\Shared\Money;
use App\Infrastructure\Persistence\InMemoryBookingRepository;

it('decides availability of a room for a slot', function (string $room, string $start, string $end, bool $available): void {
    $bookings = new InMemoryBookingRepository;
    $bookings->save(bookingFor('b1', 'A')); // room A, 2026-03-02 09:00-11:00

    $specification = new SlotIsAvailable($bookings);

    expect($specification->isSatisfiedBy(RoomId::fromString($room), TimeSlot::fromStrings($start, $end)))
        ->toBe($available);
})->with([
    'spec: 10:00-12:00 overlaps' => ['A', '2026-03-02 10:00', '2026-03-02 12:00', false],
    'spec: contiguous 11:00-12:30' => ['A', '2026-03-02 11:00', '2026-03-02 12:30', true],
    'contiguous before' => ['A', '2026-03-02 08:00', '2026-03-02 09:00', true],
    'same slot' => ['A', '2026-03-02 09:00', '2026-03-02 11:00', false],
    'same slot in another room' => ['B', '2026-03-02 09:00', '2026-03-02 11:00', true],
    'same hours another day' => ['A', '2026-03-03 09:00', '2026-03-03 11:00', true],
]);

it('is satisfied when the room has no bookings', function (): void {
    $specification = new SlotIsAvailable(new InMemoryBookingRepository);

    expect($specification->isSatisfiedBy(
        RoomId::fromString('A'),
        TimeSlot::fromStrings('2026-03-02 09:00', '2026-03-02 11:00'),
    ))->toBeTrue();
});

it('ignores cancelled bookings: cancelling frees the slot', function (): void {
    $bookings = new InMemoryBookingRepository;
    $cancelled = bookingFor('b1', 'A');
    $cancelled->cancel(BookingDateTime::parse('2026-03-01 09:00'), Money::zero());

    $bookings->save($cancelled);

    expect((new SlotIsAvailable($bookings))->isSatisfiedBy(
        RoomId::fromString('A'),
        TimeSlot::fromStrings('2026-03-02 09:00', '2026-03-02 11:00'),
    ))->toBeTrue();
});
