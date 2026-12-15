<?php

declare(strict_types=1);

namespace App\Infrastructure\Payment;

use App\Application\Port\PaymentGateway;
use App\Domain\Booking\PaymentReference;
use App\Domain\Booking\TransactionId;
use App\Domain\Shared\Money;
use LogicException;
use Override;

/**
 * Stands in when Api::create() gets no 'payments': charging is a configuration error (D83).
 */
final readonly class MissingPaymentGateway implements PaymentGateway
{
    #[Override]
    public function charge(PaymentReference $reference, Money $amount): TransactionId
    {
        throw new LogicException('No payment gateway configured: pass "payments" to Api::create().');
    }
}
