<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\BookingRepository;
use App\Domain\Customer\CustomerId;
use App\Domain\Room\RoomId;
use Override;

final class InMemoryBookingRepository implements BookingRepository
{
    /** @var array<string, Booking> */
    private array $items = [];

    #[Override]
    public function find(BookingId $id): ?Booking
    {
        return $this->items[$id->toString()] ?? null;
    }

    #[Override]
    public function save(Booking $booking): void
    {
        $this->items[$booking->id()->toString()] = $booking;
    }

    #[Override]
    public function forRoom(RoomId $room): array
    {
        return array_values(array_filter(
            $this->items,
            static fn (Booking $booking): bool => $booking->roomId()->equals($room),
        ));
    }

    #[Override]
    public function forCustomer(CustomerId $customer): array
    {
        return array_values(array_filter(
            $this->items,
            static fn (Booking $booking): bool => $booking->customerId()->equals($customer),
        ));
    }
}
