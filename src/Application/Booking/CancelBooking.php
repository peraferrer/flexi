<?php

declare(strict_types=1);

namespace App\Application\Booking;

use App\Application\Port\DomainEventPublisher;
use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingDateTime;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\BookingRepository;
use App\Domain\Booking\Exception\AlreadyCancelled;
use App\Domain\Booking\Exception\BookingNotFound;
use App\Domain\Booking\Exception\InvalidTime;
use App\Domain\Booking\Exception\TooLateToCancel;
use App\Domain\Customer\CustomerRepository;
use App\Domain\Plan\PlanCatalog;
use App\Domain\Shared\Money;
use DateTimeImmutable;
use LogicException;

final readonly class CancelBooking
{
    public function __construct(
        private BookingRepository $bookings,
        private CustomerRepository $customers,
        private PlanCatalog $plans,
        private DomainEventPublisher $events,
    ) {}

    /**
     * Checks the rules in the order of the spec and D75, returns the cancellation fee.
     *
     * @throws BookingNotFound
     * @throws AlreadyCancelled
     * @throws InvalidTime
     * @throws TooLateToCancel
     */
    public function handle(CancelBookingCommand $command): Money
    {
        $booking = $this->findBooking($command->bookingId);

        if (! $booking->status()->canBeCancelled()) {
            throw AlreadyCancelled::withId($booking->id());
        }

        $at = BookingDateTime::parse($command->at);

        if ($booking->hasStartedBy($at)) {
            throw TooLateToCancel::withId($booking->id());
        }

        $fee = $this->feeFor($booking, $at);
        $booking->cancel($at, $fee);

        $this->bookings->save($booking);
        $this->events->publish(...$booking->pullEvents());

        return $fee;
    }

    private function findBooking(string $id): Booking
    {
        $booking = $id === '' ? null : $this->bookings->find(BookingId::fromString($id));

        return $booking ?? throw BookingNotFound::withId($id);
    }

    private function feeFor(Booking $booking, DateTimeImmutable $at): Money
    {
        // Every booking is created for an existing customer: a missing one is a bug, not a spec error.
        $customer = $this->customers->find($booking->customerId())
            ?? throw new LogicException(sprintf('Customer "%s" of booking "%s" is missing.', $booking->customerId()->toString(), $booking->id()->toString()));

        return $this->plans->get($customer->plan())->cancellation()->fee($booking, $at);
    }
}
