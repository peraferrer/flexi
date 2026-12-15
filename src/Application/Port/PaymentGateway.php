<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Domain\Booking\Exception\PaymentRejected;
use App\Domain\Booking\Exception\PaymentUnavailable;
use App\Domain\Booking\PaymentReference;
use App\Domain\Booking\TransactionId;
use App\Domain\Shared\Money;

/**
 * Output port to charge a booking (D36). The adapter wraps the PayFlow client (D81).
 */
interface PaymentGateway
{
    /**
     * The reference is the idempotency key of the attempt, so a retry with it cannot
     * charge twice (D88, D90).
     *
     * @throws PaymentRejected when the gateway rejects the charge
     * @throws PaymentUnavailable when the outcome is unknown: no answer in time or an invalid one (D91)
     */
    public function charge(PaymentReference $reference, Money $amount): TransactionId;
}
