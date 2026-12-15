<?php

declare(strict_types=1);

namespace PayFlow;

/**
 * ASSUMPTION (D81): PayFlow's PHP client as we expect it from the spec. The real
 * docs/payflow.md was not shared yet; when it arrives this folder is replaced and only
 * App\Infrastructure\Payment\PayFlowPaymentGateway adapts to it.
 */
interface PayFlowClient
{
    /**
     * Charges an amount such as "40.00". Charges with an idempotency key already used are
     * not charged again: PayFlow returns the original result.
     *
     * @throws TimeoutException when PayFlow does not answer in time
     */
    public function charge(string $amount, string $idempotencyKey): ChargeResult;
}
