<?php

declare(strict_types=1);

use App\Application\Notification\Notification;
use App\Domain\Booking\PaymentReference;
use App\Domain\Shared\Money;
use App\Infrastructure\Notification\MissingNotifier;
use App\Infrastructure\Payment\MissingPaymentGateway;

/*
| Api::create() without 'payments' or 'mailer' still works for steps 1 and 2; using the
| missing dependency is a configuration error, not a spec error (D83).
*/

it('fails loudly when charging without a configured payment gateway', function (): void {
    (new MissingPaymentGateway)->charge(PaymentReference::fromString('b1#1'), Money::fromString('40.00'));
})->throws(LogicException::class, 'payments');

it('fails loudly when notifying without a configured mailer', function (): void {
    (new MissingNotifier)->send(new Notification('booking_paid', ['booking' => 'b1']));
})->throws(LogicException::class, 'mailer');
