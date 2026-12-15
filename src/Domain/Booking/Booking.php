<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Domain\Booking\Event\BookingCancelled;
use App\Domain\Booking\Event\BookingConfirmed;
use App\Domain\Booking\Event\BookingPaid;
use App\Domain\Booking\Exception\AlreadyCancelled;
use App\Domain\Booking\Exception\InvalidBookingState;
use App\Domain\Booking\Exception\TooLateToCancel;
use App\Domain\Customer\CustomerId;
use App\Domain\Room\RoomId;
use App\Domain\Shared\Money;
use App\Domain\Shared\RecordsDomainEvents;
use DateTimeImmutable;

/**
 * Aggregate root of a room booking. References room and customer by id (D52).
 */
final class Booking
{
    use RecordsDomainEvents;

    private ?Money $fee = null;

    private bool $paid = false;

    private ?TransactionId $transaction = null;

    private int $paymentAttempt = 1;

    private bool $paymentToVerify = false;

    private function __construct(
        private readonly BookingId $id,
        private readonly RoomId $roomId,
        private readonly CustomerId $customerId,
        private readonly TimeSlot $slot,
        private readonly int $people,
        private readonly Money $price,
        private BookingStatus $status,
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

    public function isActive(): bool
    {
        return $this->status->occupiesSlot();
    }

    /**
     * Cancellation fee; null while the booking is not cancelled (D73).
     */
    public function fee(): ?Money
    {
        return $this->fee;
    }

    /**
     * The start is inclusive: at the start time it is too late to cancel.
     */
    public function hasStartedBy(DateTimeImmutable $at): bool
    {
        return $at >= $this->slot->start();
    }

    /**
     * The fee comes already computed by the customer's plan, so Booking does not depend
     * on the Plan module (D80). The use case checks the rules in spec order first; these
     * guards keep the aggregate consistent on their own.
     *
     * @throws AlreadyCancelled
     * @throws TooLateToCancel
     */
    public function cancel(DateTimeImmutable $at, Money $fee): void
    {
        if (! $this->status->canBeCancelled()) {
            throw AlreadyCancelled::withId($this->id);
        }

        if ($this->hasStartedBy($at)) {
            throw TooLateToCancel::withId($this->id);
        }

        $this->status = BookingStatus::Cancelled;
        $this->fee = $fee;
        $this->record(new BookingCancelled($this->id, $this->customerId, $fee));
    }

    /**
     * The gateway charge comes already done by the use case, so a rejected or unavailable
     * payment never changes the booking. Null transaction: nothing was charged (price 0.00).
     * Paying twice is rejected here; returning the same result is the use case's job.
     *
     * @throws InvalidBookingState
     */
    public function markPaid(?TransactionId $transaction): void
    {
        $this->guardPayable();

        $this->status = BookingStatus::Paid;
        $this->paid = true;
        $this->transaction = $transaction;
        $this->paymentToVerify = false;
        $this->record(new BookingPaid($this->id, $this->customerId, $this->price));
    }

    /**
     * True once paid, also after a later cancellation (D82).
     */
    public function hasBeenPaid(): bool
    {
        return $this->paid;
    }

    public function transaction(): ?TransactionId
    {
        return $this->transaction;
    }

    /**
     * Idempotency key of the current payment attempt (D90).
     */
    public function paymentReference(): PaymentReference
    {
        return PaymentReference::fromString(sprintf('%s#%d', $this->id->toString(), $this->paymentAttempt));
    }

    /**
     * A definitive rejection: the next attempt needs a new reference, because the gateway
     * answers a used one with the same rejection (D90).
     *
     * @throws InvalidBookingState
     */
    public function paymentRejected(): void
    {
        $this->guardPayable();

        $this->paymentAttempt++;
        $this->paymentToVerify = false;
    }

    /**
     * Timeout or invalid answer: the charge may have happened (D91). The reference is kept,
     * so a retry cannot charge twice, and the booking stays flagged for verification, also
     * if it is cancelled instead of retried. Reconciliation is out of scope.
     *
     * @throws InvalidBookingState
     */
    public function paymentOutcomeUnknown(): void
    {
        $this->guardPayable();

        $this->paymentToVerify = true;
    }

    public function hasPaymentToVerify(): bool
    {
        return $this->paymentToVerify;
    }

    /**
     * Plan's included half hours this booking consumed; summed to derive monthly usage (D77).
     */
    public function includedHalfHours(): int
    {
        return $this->includedHalfHours;
    }

    /**
     * @throws InvalidBookingState
     */
    private function guardPayable(): void
    {
        if (! $this->status->canBePaid()) {
            throw InvalidBookingState::cannotPay($this->id);
        }
    }
}
