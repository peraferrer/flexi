<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Domain\Booking\BookingId;
use App\Domain\Booking\Exception\PaymentRejected;
use App\Domain\Booking\Exception\PaymentUnavailable;
use App\Domain\Booking\TransactionId;
use App\Domain\Shared\Money;

/**
 * Output port to charge a booking (D36). The adapter wraps the PayFlow client (D81).
 */
interface PaymentGateway
{
    /**
     * The reference doubles as idempotency key, so a retry after a timeout does not
     * charge twice (D88).
     *
     * @throws PaymentRejected when the gateway rejects the charge
     * @throws PaymentUnavailable when the gateway does not answer in time
     */
    public function charge(BookingId $reference, Money $amount): TransactionId;
}
