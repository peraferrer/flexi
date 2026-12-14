<?php

declare(strict_types=1);

namespace App\Application\Booking;

use App\Application\Port\DomainEventPublisher;
use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\BookingRepository;
use App\Domain\Booking\Exception\DuplicateBookingId;
use App\Domain\Booking\Exception\InvalidTime;
use App\Domain\Booking\Exception\SlotOverlaps;
use App\Domain\Booking\Specification\SlotIsAvailable;
use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\Customer;
use App\Domain\Customer\CustomerId;
use App\Domain\Customer\CustomerRepository;
use App\Domain\Customer\Exception\CustomerNotFound;
use App\Domain\Plan\PlanCatalog;
use App\Domain\Room\Exception\InvalidPeople;
use App\Domain\Room\Exception\RoomNotFound;
use App\Domain\Room\Room;
use App\Domain\Room\RoomId;
use App\Domain\Room\RoomRepository;
use App\Domain\Shared\Money;

final readonly class BookRoom
{
    public function __construct(
        private BookingRepository $bookings,
        private RoomRepository $rooms,
        private CustomerRepository $customers,
        private SlotIsAvailable $slotIsAvailable,
        private PlanCatalog $plans,
        private DomainEventPublisher $events,
    ) {}

    /**
     * Checks the rules in the exact order of the spec and returns the first violation (D32).
     *
     * @throws DuplicateBookingId
     * @throws RoomNotFound
     * @throws CustomerNotFound
     * @throws InvalidTime
     * @throws InvalidPeople
     * @throws SlotOverlaps
     */
    public function handle(BookRoomCommand $command): Money
    {
        $id = BookingId::fromString($command->bookingId);

        if ($this->bookings->find($id) instanceof Booking) {
            throw DuplicateBookingId::withId($id);
        }

        $room = $this->findRoom($command->roomId);
        $customer = $this->findCustomer($command->customerId);
        $slot = TimeSlot::fromStrings($command->start, $command->end);

        if (! $room->accepts($command->people)) {
            throw InvalidPeople::forCapacity($command->people, $room->capacity());
        }

        if (! $this->slotIsAvailable->isSatisfiedBy($room->id(), $slot)) {
            throw SlotOverlaps::inRoom($room->id());
        }

        $quote = $this->plans->get($customer->plan())->pricing()->price($room, $customer, $slot);
        $booking = Booking::confirm(
            $id,
            $room->id(),
            $customer->id(),
            $slot,
            $command->people,
            $quote->price,
            $quote->includedHalfHours,
        );

        $this->bookings->save($booking);
        $this->events->publish(...$booking->pullEvents());

        return $quote->price;
    }

    private function findRoom(string $id): Room
    {
        $room = $id === '' ? null : $this->rooms->find(RoomId::fromString($id));

        return $room ?? throw RoomNotFound::withId($id);
    }

    private function findCustomer(string $id): Customer
    {
        $customer = $id === '' ? null : $this->customers->find(CustomerId::fromString($id));

        return $customer ?? throw CustomerNotFound::withId($id);
    }
}
