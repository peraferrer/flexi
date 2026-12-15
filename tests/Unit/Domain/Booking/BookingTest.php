<?php

declare(strict_types=1);

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingDateTime;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\BookingStatus;
use App\Domain\Booking\Event\BookingCancelled;
use App\Domain\Booking\Event\BookingConfirmed;
use App\Domain\Booking\Event\BookingPaid;
use App\Domain\Booking\Exception\AlreadyCancelled;
use App\Domain\Booking\Exception\InvalidBookingState;
use App\Domain\Booking\Exception\PaymentRejected;
use App\Domain\Booking\Exception\PaymentUnavailable;
use App\Domain\Booking\Exception\TooLateToCancel;
use App\Domain\Booking\PaymentReference;
use App\Domain\Booking\TimeSlot;
use App\Domain\Booking\TransactionId;
use App\Domain\Customer\CustomerId;
use App\Domain\Room\RoomId;
use App\Domain\Shared\Money;

function confirmedBooking(): Booking
{
    return Booking::confirm(
        BookingId::fromString('b1'),
        RoomId::fromString('A'),
        CustomerId::fromString('c1'),
        TimeSlot::fromStrings('2026-03-02 09:00', '2026-03-02 11:00'),
        4,
        Money::fromString('40.00'),
    );
}

it('is confirmed with all its data, referencing room and customer by id (D52)', function (): void {
    $booking = confirmedBooking();

    expect($booking->id()->toString())->toBe('b1')
        ->and($booking->roomId()->toString())->toBe('A')
        ->and($booking->customerId()->toString())->toBe('c1')
        ->and($booking->slot()->startString())->toBe('2026-03-02 09:00')
        ->and($booking->people())->toBe(4)
        ->and($booking->price()->toString())->toBe('40.00')
        ->and($booking->status())->toBe(BookingStatus::Confirmed)
        ->and($booking->status()->value)->toBe('confirmed');
});

it('records a BookingConfirmed event with its data and no timestamp (D53)', function (): void {
    $events = confirmedBooking()->pullEvents();

    expect($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(BookingConfirmed::class);

    /** @var BookingConfirmed $event */
    $event = $events[0];

    expect($event->bookingId->toString())->toBe('b1')
        ->and($event->roomId->toString())->toBe('A')
        ->and($event->customerId->toString())->toBe('c1')
        ->and($event->slot->endString())->toBe('2026-03-02 11:00')
        ->and($event->price->toString())->toBe('40.00');
});

it('releases its events only once', function (): void {
    $booking = confirmedBooking();
    $booking->pullEvents();

    expect($booking->pullEvents())->toBe([]);
});

it('records no included hours by default and the ones it is given', function (): void {
    $withIncluded = Booking::confirm(
        BookingId::fromString('b2'),
        RoomId::fromString('A'),
        CustomerId::fromString('c1'),
        TimeSlot::fromStrings('2026-03-02 09:00', '2026-03-02 11:00'),
        4,
        Money::zero(),
        4,
    );

    expect(confirmedBooking()->includedHalfHours())->toBe(0)
        ->and($withIncluded->includedHalfHours())->toBe(4);
});

describe('cancellation (step 2)', function (): void {
    it('is active and has no fee while confirmed', function (): void {
        $booking = confirmedBooking();

        expect($booking->isActive())->toBeTrue()
            ->and($booking->fee())->toBeNull();
    });

    it('becomes cancelled with its fee and stops being active', function (): void {
        $booking = confirmedBooking();
        $booking->cancel(BookingDateTime::parse('2026-03-02 08:00'), Money::fromString('20.00'));

        expect($booking->status())->toBe(BookingStatus::Cancelled)
            ->and($booking->isActive())->toBeFalse()
            ->and($booking->fee()?->toString())->toBe('20.00');
    });

    it('records a BookingCancelled event with its fee', function (): void {
        $booking = confirmedBooking();
        $booking->pullEvents();
        $booking->cancel(BookingDateTime::parse('2026-03-01 08:00'), Money::zero());

        $events = $booking->pullEvents();

        expect($events)->toHaveCount(1)
            ->and($events[0])->toBeInstanceOf(BookingCancelled::class);

        /** @var BookingCancelled $event */
        $event = $events[0];

        expect($event->bookingId->toString())->toBe('b1')
            ->and($event->customerId->toString())->toBe('c1')
            ->and($event->fee->toString())->toBe('0.00');
    });

    it('rejects cancelling twice', function (): void {
        $booking = confirmedBooking();
        $booking->cancel(BookingDateTime::parse('2026-03-01 08:00'), Money::zero());
        $booking->cancel(BookingDateTime::parse('2026-03-01 09:00'), Money::zero());
    })->throws(AlreadyCancelled::class);

    it('knows whether it has started at a given moment (start is inclusive)', function (string $at, bool $started): void {
        expect(confirmedBooking()->hasStartedBy(BookingDateTime::parse($at)))->toBe($started);
    })->with([
        'a minute before' => ['2026-03-02 08:59', false],
        'at start' => ['2026-03-02 09:00', true],
        'during' => ['2026-03-02 10:00', true],
        'after the end' => ['2026-03-02 12:00', true],
    ]);

    it('rejects cancelling once it has started (spec: too_late)', function (string $at): void {
        confirmedBooking()->cancel(BookingDateTime::parse($at), Money::zero());
    })->throws(TooLateToCancel::class)->with(['2026-03-02 09:00', '2026-03-02 10:00']);

    it('exposes the spec error codes', function (): void {
        $id = BookingId::fromString('b1');

        expect(AlreadyCancelled::withId($id)->errorCode()->code())->toBe('already_cancelled')
            ->and(TooLateToCancel::withId($id)->errorCode()->code())->toBe('too_late');
    });
});

describe('payment (step 3)', function (): void {
    it('is not paid and has no transaction while confirmed', function (): void {
        $booking = confirmedBooking();

        expect($booking->hasBeenPaid())->toBeFalse()
            ->and($booking->transaction())->toBeNull();
    });

    it('becomes paid with its transaction and keeps its slot', function (): void {
        $booking = confirmedBooking();
        $booking->markPaid(TransactionId::fromString('txn_1'));

        expect($booking->status())->toBe(BookingStatus::Paid)
            ->and($booking->hasBeenPaid())->toBeTrue()
            ->and($booking->transaction()?->toString())->toBe('txn_1')
            ->and($booking->isActive())->toBeTrue();
    });

    it('becomes paid without a transaction when nothing was charged (price 0.00)', function (): void {
        $booking = confirmedBooking();
        $booking->markPaid(null);

        expect($booking->status())->toBe(BookingStatus::Paid)
            ->and($booking->hasBeenPaid())->toBeTrue()
            ->and($booking->transaction())->toBeNull();
    });

    it('records a BookingPaid event with its price as the amount', function (): void {
        $booking = confirmedBooking();
        $booking->pullEvents();
        $booking->markPaid(TransactionId::fromString('txn_1'));

        $events = $booking->pullEvents();

        expect($events)->toHaveCount(1)
            ->and($events[0])->toBeInstanceOf(BookingPaid::class);

        /** @var BookingPaid $event */
        $event = $events[0];

        expect($event->bookingId->toString())->toBe('b1')
            ->and($event->customerId->toString())->toBe('c1')
            ->and($event->amount->toString())->toBe('40.00');
    });

    it('rejects paying a cancelled booking (spec: invalid_state)', function (): void {
        $booking = confirmedBooking();
        $booking->cancel(BookingDateTime::parse('2026-03-01 08:00'), Money::zero());
        $booking->markPaid(TransactionId::fromString('txn_1'));
    })->throws(InvalidBookingState::class);

    it('rejects paying twice: idempotency is the use case\'s job', function (): void {
        $booking = confirmedBooking();
        $booking->markPaid(TransactionId::fromString('txn_1'));
        $booking->markPaid(TransactionId::fromString('txn_2'));
    })->throws(InvalidBookingState::class);

    it('can be cancelled once paid, keeping its transaction (D82)', function (): void {
        $booking = confirmedBooking();
        $booking->markPaid(TransactionId::fromString('txn_1'));
        $booking->cancel(BookingDateTime::parse('2026-03-02 08:00'), Money::fromString('20.00'));

        expect($booking->status())->toBe(BookingStatus::Cancelled)
            ->and($booking->hasBeenPaid())->toBeTrue()
            ->and($booking->transaction()?->toString())->toBe('txn_1')
            ->and($booking->fee()?->toString())->toBe('20.00');
    });

    it('exposes the spec error codes', function (): void {
        $reference = PaymentReference::fromString('b1#1');

        expect(InvalidBookingState::cannotPay(BookingId::fromString('b1'))->errorCode()->code())->toBe('invalid_state')
            ->and(PaymentRejected::withReference($reference)->errorCode()->code())->toBe('payment_rejected')
            ->and(PaymentUnavailable::withReference($reference)->errorCode()->code())->toBe('payment_unavailable');
    });
});

describe('payment attempts (D90, D91)', function (): void {
    it('starts with the first payment reference and nothing to verify', function (): void {
        $booking = confirmedBooking();

        expect($booking->paymentReference()->toString())->toBe('b1#1')
            ->and($booking->hasPaymentToVerify())->toBeFalse();
    });

    it('moves to a new reference after a rejection: the gateway keeps answering a used key the same', function (): void {
        $booking = confirmedBooking();
        $booking->paymentRejected();

        expect($booking->paymentReference()->toString())->toBe('b1#2')
            ->and($booking->status())->toBe(BookingStatus::Confirmed)
            ->and($booking->hasPaymentToVerify())->toBeFalse();
    });

    it('keeps the reference after an uncertain outcome, so a retry cannot charge twice, and flags it for verification', function (): void {
        $booking = confirmedBooking();
        $booking->paymentOutcomeUnknown();

        expect($booking->paymentReference()->toString())->toBe('b1#1')
            ->and($booking->status())->toBe(BookingStatus::Confirmed)
            ->and($booking->hasPaymentToVerify())->toBeTrue();
    });

    it('clears the verification flag once the outcome is known', function (string $outcome, bool $paid): void {
        $booking = confirmedBooking();
        $booking->paymentOutcomeUnknown();

        $paid ? $booking->markPaid(TransactionId::fromString('txn_1')) : $booking->{$outcome}();

        expect($booking->hasPaymentToVerify())->toBeFalse();
    })->with([
        'paid' => ['markPaid', true],
        'rejected' => ['paymentRejected', false],
    ]);

    it('keeps the verification flag when cancelled, as a trace of a possibly hidden charge', function (): void {
        $booking = confirmedBooking();
        $booking->paymentOutcomeUnknown();
        $booking->cancel(BookingDateTime::parse('2026-03-01 08:00'), Money::zero());

        expect($booking->hasPaymentToVerify())->toBeTrue();
    });

    it('rejects recording attempts on bookings that cannot be paid', function (string $attempt): void {
        $booking = confirmedBooking();
        $booking->markPaid(TransactionId::fromString('txn_1'));
        $booking->{$attempt}();
    })->throws(InvalidBookingState::class)->with(['paymentRejected', 'paymentOutcomeUnknown']);
});
