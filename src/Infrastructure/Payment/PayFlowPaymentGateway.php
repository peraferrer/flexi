<?php

declare(strict_types=1);

namespace App\Infrastructure\Payment;

use App\Application\Port\PaymentGateway;
use App\Domain\Booking\Exception\PaymentRejected;
use App\Domain\Booking\Exception\PaymentUnavailable;
use App\Domain\Booking\PaymentReference;
use App\Domain\Booking\TransactionId;
use App\Domain\Shared\Money;
use Override;
use PayFlow\PayFlowClient;
use PayFlow\TimeoutException;

/**
 * Adapts the PayFlow client (not modified) to the PaymentGateway port. ASSUMPTION (D81):
 * written against the assumed client in external/PayFlow; when docs/payflow.md arrives,
 * only this class and the test fakes change.
 */
final readonly class PayFlowPaymentGateway implements PaymentGateway
{
    public function __construct(private PayFlowClient $client) {}

    #[Override]
    public function charge(PaymentReference $reference, Money $amount): TransactionId
    {
        try {
            $result = $this->client->charge($amount->toString(), $reference->toString());
        } catch (TimeoutException) {
            throw PaymentUnavailable::withReference($reference);
        }

        if (! $result->approved) {
            throw PaymentRejected::withReference($reference);
        }

        // Approved without a transaction: the charge may have happened, but it cannot be
        // recorded. Treated as an uncertain outcome, never as an exception out of Api (D91).
        if ($result->transactionId === null || $result->transactionId === '') {
            throw PaymentUnavailable::withReference($reference);
        }

        return TransactionId::fromString($result->transactionId);
    }
}
