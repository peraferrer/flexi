<?php

declare(strict_types=1);

use App\Application\Booking\PayBooking;
use App\Application\Booking\PayBookingCommand;
use App\Domain\Booking\BookingDateTime;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\BookingStatus;
use App\Domain\Booking\Event\BookingPaid;
use App\Domain\Booking\Exception\BookingNotFound;
use App\Domain\Booking\Exception\InvalidBookingState;
use App\Domain\Booking\Exception\PaymentRejected;
use App\Domain\Booking\Exception\PaymentUnavailable;
use App\Domain\Booking\PaymentReference;
use App\Domain\Shared\Money;
use App\Infrastructure\Event\InMemoryDomainEventPublisher;
use App\Infrastructure\Persistence\InMemoryBookingRepository;
use Tests\Support\ScriptedPaymentGateway;

/*
| Order (spec + plan): booking_not_found -> already paid (same result) -> invalid_state
| -> price 0.00 (no charge) -> payment_rejected / payment_unavailable.
*/

beforeEach(function (): void {
    $this->bookings = new InMemoryBookingRepository;
    $this->gateway = new ScriptedPaymentGateway;
    $this->events = new InMemoryDomainEventPublisher;
    $this->pay = new PayBooking($this->bookings, $this->gateway, $this->events);

    $this->bookings->save(bookingFor('b1', 'A')); // 40.00
});

function payCommand(string $bookingId = 'b1'): PayBookingCommand
{
    return new PayBookingCommand($bookingId);
}

function paidEvents(InMemoryDomainEventPublisher $events): array
{
    return array_values(array_filter($events->published(), static fn (object $event): bool => $event instanceof BookingPaid));
}

it('rejects unknown or blank booking ids (booking_not_found)', function (string $id): void {
    $this->pay->handle(payCommand($id));
})->throws(BookingNotFound::class)->with(['unknown' => ['b9'], 'blank' => ['']]);

it('charges the booking price with its payment reference and marks it paid', function (): void {
    $transaction = $this->pay->handle(payCommand());

    $booking = $this->bookings->find(BookingId::fromString('b1'));

    expect($transaction?->toString())->toBe('txn_1')
        ->and($this->gateway->charges)->toBe([['reference' => 'b1#1', 'amount' => '40.00']])
        ->and($booking?->status())->toBe(BookingStatus::Paid)
        ->and($booking?->transaction()?->toString())->toBe('txn_1');
});

it('publishes BookingPaid with the amount charged', function (): void {
    $this->pay->handle(payCommand());

    $events = paidEvents($this->events);

    expect($events)->toHaveCount(1)
        ->and($events[0]->amount->toString())->toBe('40.00');
});

it('returns the same result for a paid booking without charging or publishing again', function (): void {
    $first = $this->pay->handle(payCommand());
    $second = $this->pay->handle(payCommand());

    expect($second?->toString())->toBe($first?->toString())
        ->and($this->gateway->charges)->toHaveCount(1)
        ->and(paidEvents($this->events))->toHaveCount(1);
});

it('marks a 0.00 booking paid without calling the gateway, with no transaction (D85)', function (): void {
    $this->bookings->save(bookingOf('b2', 'c1', '0.00'));

    $transaction = $this->pay->handle(payCommand('b2'));

    expect($transaction)->toBeNull()
        ->and($this->gateway->charges)->toBe([])
        ->and($this->bookings->find(BookingId::fromString('b2'))?->status())->toBe(BookingStatus::Paid)
        ->and(paidEvents($this->events)[0]->amount->toString())->toBe('0.00');
});

it('rejects paying a cancelled booking without calling the gateway (invalid_state)', function (bool $paidFirst): void {
    if ($paidFirst) {
        $this->pay->handle(payCommand());
    }

    $booking = $this->bookings->find(BookingId::fromString('b1'));
    $booking?->cancel(BookingDateTime::parse('2026-03-01 09:00'), Money::zero());
    $chargesBefore = count($this->gateway->charges);

    expect(fn () => $this->pay->handle(payCommand()))->toThrow(InvalidBookingState::class)
        ->and($this->gateway->charges)->toHaveCount($chargesBefore);
})->with(['confirmed then cancelled' => [false], 'paid then cancelled' => [true]]);

it('keeps the booking confirmed when the gateway fails, and lets it be paid again (D90, D91)', function (Throwable $failure, array $references, bool $toVerify): void {
    $this->gateway->failNextWith($failure);

    expect(fn () => $this->pay->handle(payCommand()))->toThrow($failure::class);

    $booking = $this->bookings->find(BookingId::fromString('b1'));

    expect($booking?->status())->toBe(BookingStatus::Confirmed)
        ->and($booking?->transaction())->toBeNull()
        ->and($booking?->hasPaymentToVerify())->toBe($toVerify)
        ->and(paidEvents($this->events))->toBe([]);

    $retry = $this->pay->handle(payCommand());

    expect($retry?->toString())->toBe('txn_2')
        ->and(array_column($this->gateway->charges, 'reference'))->toBe($references)
        ->and($this->bookings->find(BookingId::fromString('b1'))?->hasPaymentToVerify())->toBeFalse();
})->with([
    'rejected: retry with a new reference' => [
        fn (): PaymentRejected => PaymentRejected::withReference(PaymentReference::fromString('b1#1')),
        ['b1#1', 'b1#2'],
        false,
    ],
    'uncertain: retry with the same reference, flagged meanwhile' => [
        fn (): PaymentUnavailable => PaymentUnavailable::withReference(PaymentReference::fromString('b1#1')),
        ['b1#1', 'b1#1'],
        true,
    ],
]);
