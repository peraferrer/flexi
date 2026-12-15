<?php

declare(strict_types=1);

use App\Application\Port\PaymentGateway;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\Exception\PaymentRejected;
use App\Domain\Booking\Exception\PaymentUnavailable;
use App\Domain\Shared\Money;
use App\Infrastructure\Payment\PayFlowPaymentGateway;
use Tests\Support\FakePayFlowClient;

beforeEach(function (): void {
    $this->client = new FakePayFlowClient;
    $this->gateway = new PayFlowPaymentGateway($this->client);
});

function chargeB1(PaymentGateway $gateway): string
{
    return $gateway->charge(BookingId::fromString('b1'), Money::fromString('40.00'))->toString();
}

it('implements the application port', function (): void {
    expect($this->gateway)->toBeInstanceOf(PaymentGateway::class);
});

it('charges the amount as a 2-decimal string with the booking id as idempotency key (D88)', function (): void {
    expect(chargeB1($this->gateway))->toBe('txn_1')
        ->and($this->client->calls)->toBe([['amount' => '40.00', 'idempotencyKey' => 'b1']]);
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

it('refuses an approval without a transaction id: an invalid gateway answer, not a spec error', function (): void {
    $this->client->approveWithoutIdNext();

    chargeB1($this->gateway);
})->throws(UnexpectedValueException::class);
