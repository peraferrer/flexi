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
     * nothing was charged (price 0.00). A failed payment leaves the booking confirmed and
     * retryable: after a rejection with a new reference (D90), after an uncertain outcome
     * with the same one, flagged for verification (D91).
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

        $transaction = $booking->price()->isPositive() ? $this->charge($booking) : null;

        $booking->markPaid($transaction);

        $this->bookings->save($booking);
        $this->events->publish(...$booking->pullEvents());

        return $transaction;
    }

    /**
     * @throws PaymentRejected
     * @throws PaymentUnavailable
     */
    private function charge(Booking $booking): TransactionId
    {
        try {
            return $this->payments->charge($booking->paymentReference(), $booking->price());
        } catch (PaymentRejected $rejected) {
            $booking->paymentRejected();
            $this->bookings->save($booking);

            throw $rejected;
        } catch (PaymentUnavailable $unknown) {
            $booking->paymentOutcomeUnknown();
            $this->bookings->save($booking);

            throw $unknown;
        }
    }

    private function findBooking(string $id): Booking
    {
        $booking = $id === '' ? null : $this->bookings->find(BookingId::fromString($id));

        return $booking ?? throw BookingNotFound::withId($id);
    }
}
