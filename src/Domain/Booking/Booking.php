<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Domain\Booking\Event\BookingConfirmed;
use App\Domain\Customer\CustomerId;
use App\Domain\Room\RoomId;
use App\Domain\Shared\Money;
use App\Domain\Shared\RecordsDomainEvents;

/**
 * Aggregate root of a room booking. References room and customer by id (D52).
 */
final class Booking
{
    use RecordsDomainEvents;

    private function __construct(
        private readonly BookingId $id,
        private readonly RoomId $roomId,
        private readonly CustomerId $customerId,
        private readonly TimeSlot $slot,
        private readonly int $people,
        private readonly Money $price,
        private readonly BookingStatus $status,
        private readonly int $includedHalfHours,
    ) {}

    /**
     * Creates a confirmed booking. Business rules (availability, capacity) are
     * checked by the BookRoom use case before calling this. Receives price and included
     * half hours already computed, so Booking does not depend on the Plan module (D80).
     */
    public static function confirm(
        BookingId $id,
        RoomId $roomId,
        CustomerId $customerId,
        TimeSlot $slot,
        int $people,
        Money $price,
        int $includedHalfHours = 0,
    ): self {
        $booking = new self($id, $roomId, $customerId, $slot, $people, $price, BookingStatus::Confirmed, $includedHalfHours);
        $booking->record(new BookingConfirmed($id, $roomId, $customerId, $slot, $price));

        return $booking;
    }

    public function id(): BookingId
    {
        return $this->id;
    }

    public function roomId(): RoomId
    {
        return $this->roomId;
    }

    public function customerId(): CustomerId
    {
        return $this->customerId;
    }

    public function slot(): TimeSlot
    {
        return $this->slot;
    }

    public function people(): int
    {
        return $this->people;
    }

    public function price(): Money
    {
        return $this->price;
    }

    public function status(): BookingStatus
    {
        return $this->status;
    }

    /**
     * Plan's included half hours this booking consumed; summed to derive monthly usage (D77).
     */
    public function includedHalfHours(): int
    {
        return $this->includedHalfHours;
    }
}
