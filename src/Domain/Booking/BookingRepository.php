<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Domain\Customer\CustomerId;
use App\Domain\Room\RoomId;

/**
 * Persistence port for Booking (D34, D36). Returns null when absent: deciding whether
 * that is an error belongs to the use case (D56).
 */
interface BookingRepository
{
    public function find(BookingId $id): ?Booking;

    public function save(Booking $booking): void;

    /**
     * Bookings of a room, in insertion order. Overlap is decided by the domain
     * (SlotIsAvailable), not by the repository (D57).
     *
     * @return list<Booking>
     */
    public function forRoom(RoomId $room): array;

    /**
     * Bookings of a customer, in insertion order; used to derive included-hours usage (D77).
     *
     * @return list<Booking>
     */
    public function forCustomer(CustomerId $customer): array;
}
