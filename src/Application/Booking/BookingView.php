<?php

declare(strict_types=1);

namespace App\Application\Booking;

use App\Domain\Booking\Booking;

/**
 * Read model of a booking with presentation-ready values (D61).
 */
final readonly class BookingView
{
    public function __construct(
        public string $room,
        public string $customer,
        public string $start,
        public string $end,
        public int $people,
        public string $status,
        public string $price,
        public ?string $fee = null,
        public bool $paid = false,
        public ?string $transaction = null,
        public bool $paymentToVerify = false,
    ) {}

    public static function fromBooking(Booking $booking): self
    {
        return new self(
            $booking->roomId()->toString(),
            $booking->customerId()->toString(),
            $booking->slot()->startString(),
            $booking->slot()->endString(),
            $booking->people(),
            $booking->status()->value,
            $booking->price()->toString(),
            $booking->fee()?->toString(),
            $booking->hasBeenPaid(),
            $booking->transaction()?->toString(),
            $booking->hasPaymentToVerify(),
        );
    }
}
