<?php

declare(strict_types=1);

namespace App\Application\Booking;

use App\Application\Port\DomainEventPublisher;
use App\Application\Port\PaymentGateway;
use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\BookingRepository;
use App\Domain\Booking\BookingStatus;
use App\Domain\Booking\Exception\BookingNotFound;
use App\Domain\Booking\Exception\InvalidBookingState;
use App\Domain\Booking\Exception\PaymentRejected;
use App\Domain\Booking\Exception\PaymentUnavailable;
use App\Domain\Booking\TransactionId;

final readonly class PayBooking
{
    public function __construct(
        private BookingRepository $bookings,
        private PaymentGateway $payments,
        private DomainEventPublisher $events,
    ) {}

    /**
     * Checks the rules in the order of the plan and returns the transaction, null when
     * nothing was charged (price 0.00). The charge happens before touching the booking,
     * so a failed payment leaves it confirmed and retryable.
     *
     * @throws BookingNotFound
     * @throws InvalidBookingState
     * @throws PaymentRejected
     * @throws PaymentUnavailable
     */
    public function handle(PayBookingCommand $command): ?TransactionId
    {
        $booking = $this->findBooking($command->bookingId);

        // Idempotency (D88): a paid booking answers with its result, without charging again.
        if ($booking->status() === BookingStatus::Paid) {
            return $booking->transaction();
        }

        if (! $booking->status()->canBePaid()) {
            throw InvalidBookingState::cannotPay($booking->id());
        }

        $transaction = $booking->price()->isPositive()
            ? $this->payments->charge($booking->id(), $booking->price())
            : null;

        $booking->markPaid($transaction);

        $this->bookings->save($booking);
        $this->events->publish(...$booking->pullEvents());

        return $transaction;
    }

    private function findBooking(string $id): Booking
    {
        $booking = $id === '' ? null : $this->bookings->find(BookingId::fromString($id));

        return $booking ?? throw BookingNotFound::withId($id);
    }
}
