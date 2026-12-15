<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\PaymentGateway;
use App\Domain\Booking\PaymentReference;
use App\Domain\Booking\TransactionId;
use App\Domain\Shared\Money;
use Override;
use Throwable;

/**
 * PaymentGateway double for use case tests: approves with txn_<n> unless an outcome
 * (an exception to throw) is scripted, and records every charge.
 */
final class ScriptedPaymentGateway implements PaymentGateway
{
    /** @var list<array{reference: string, amount: string}> */
    public array $charges = [];

    /** @var list<Throwable> */
    private array $failures = [];

    public function failNextWith(Throwable $failure): self
    {
        $this->failures[] = $failure;

        return $this;
    }

    #[Override]
    public function charge(PaymentReference $reference, Money $amount): TransactionId
    {
        $this->charges[] = ['reference' => $reference->toString(), 'amount' => $amount->toString()];

        $failure = array_shift($this->failures);

        if ($failure instanceof Throwable) {
            throw $failure;
        }

        return TransactionId::fromString('txn_'.count($this->charges));
    }
}
