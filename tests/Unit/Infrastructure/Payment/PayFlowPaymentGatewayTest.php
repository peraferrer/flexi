<?php

declare(strict_types=1);

use App\Application\Port\PaymentGateway;
use App\Domain\Booking\Exception\PaymentRejected;
use App\Domain\Booking\Exception\PaymentUnavailable;
use App\Domain\Booking\PaymentReference;
use App\Domain\Shared\Money;
use App\Infrastructure\Payment\PayFlowPaymentGateway;
use Tests\Support\FakePayFlowClient;

beforeEach(function (): void {
    $this->client = new FakePayFlowClient;
    $this->gateway = new PayFlowPaymentGateway($this->client);
});

function chargeB1(PaymentGateway $gateway, string $reference = 'b1#1'): string
{
    return $gateway->charge(PaymentReference::fromString($reference), Money::fromString('40.00'))->toString();
}

it('implements the application port', function (): void {
    expect($this->gateway)->toBeInstanceOf(PaymentGateway::class);
});

it('charges the amount as a 2-decimal string with the payment reference as idempotency key (D90)', function (): void {
    expect(chargeB1($this->gateway))->toBe('txn_1')
        ->and($this->client->calls)->toBe([['amount' => '40.00', 'idempotencyKey' => 'b1#1']]);
});

it('translates a rejection into payment_rejected', function (): void {
    $this->client->rejectNext();

    chargeB1($this->gateway);
})->throws(PaymentRejected::class);

it('translates a timeout into payment_unavailable', function (): void {
    $this->client->timeoutNext();

    chargeB1($this->gateway);
})->throws(PaymentUnavailable::class);

it('does not charge twice when retrying after a timeout that did charge (D88)', function (): void {
    $this->client->timeoutAfterChargingNext();

    expect(fn (): string => chargeB1($this->gateway))->toThrow(PaymentUnavailable::class)
        ->and(chargeB1($this->gateway))->toBe('txn_1')
        ->and($this->client->charged())->toBe(1);
});

it('treats an approval without a transaction id as an uncertain outcome: payment_unavailable (D91)', function (): void {
    $this->client->approveWithoutIdNext();

    chargeB1($this->gateway);
})->throws(PaymentUnavailable::class);

it('gets the same rejection for a used key: retries after a rejection need a new reference (D90)', function (): void {
    $this->client->rejectNext();

    expect(fn (): string => chargeB1($this->gateway))->toThrow(PaymentRejected::class)
        ->and(fn (): string => chargeB1($this->gateway))->toThrow(PaymentRejected::class)
        ->and(chargeB1($this->gateway, 'b1#2'))->toBe('txn_1');
});
