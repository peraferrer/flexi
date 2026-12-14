<?php

declare(strict_types=1);

use App\Application\Booking\CancelBooking;
use App\Application\Booking\CancelBookingCommand;
use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\BookingStatus;
use App\Domain\Booking\Event\BookingCancelled;
use App\Domain\Booking\Exception\AlreadyCancelled;
use App\Domain\Booking\Exception\BookingNotFound;
use App\Domain\Booking\Exception\InvalidTime;
use App\Domain\Booking\Exception\TooLateToCancel;
use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\Customer;
use App\Domain\Customer\CustomerId;
use App\Domain\Customer\PlanCode;
use App\Domain\Plan\Cancellation\CancellationPolicy;
use App\Domain\Plan\Cancellation\NoticeBasedFee;
use App\Domain\Room\RoomId;
use App\Domain\Shared\Exception\DomainRuleViolation;
use App\Domain\Shared\Money;
use App\Infrastructure\Event\InMemoryDomainEventPublisher;
use App\Infrastructure\Persistence\InMemoryBookingRepository;
use App\Infrastructure\Persistence\InMemoryCustomerRepository;

/*
| Error order (spec + D75): booking_not_found -> already_cancelled -> invalid_time -> too_late.
| Every booking here starts 2026-03-02 09:00.
*/

beforeEach(function (): void {
    $this->bookings = new InMemoryBookingRepository;
    $this->customers = new InMemoryCustomerRepository;
    $this->events = new InMemoryDomainEventPublisher;

    foreach (['c1' => 'basic', 'p1' => 'pro', 'e1' => 'enterprise', 'f1' => 'fixed'] as $id => $plan) {
        $this->customers->save(Customer::register(CustomerId::fromString($id), PlanCode::fromString($plan)));
    }

    $this->cancel = new CancelBooking(
        $this->bookings,
        $this->customers,
        planCatalog(
            plan('basic', cancellation: new NoticeBasedFee(24, 50)),
            plan('pro', cancellation: new NoticeBasedFee(2, 25)),
            plan('enterprise'),
            plan('fixed', cancellation: new class implements CancellationPolicy
            {
                public function fee(Booking $booking, DateTimeImmutable $at): Money
                {
                    return Money::fromString('7.77');
                }
            }),
        ),
        $this->events,
    );

    $this->bookings->save(bookingFor('b1', 'A')); // c1 (basic), 40.00
});

function bookingOf(string $id, string $customer, string $price): Booking
{
    return Booking::confirm(
        BookingId::fromString($id),
        RoomId::fromString('A'),
        CustomerId::fromString($customer),
        TimeSlot::fromStrings('2026-03-02 09:00', '2026-03-02 11:00'),
        2,
        Money::fromString($price),
    );
}

function cancelCommand(string $bookingId = 'b1', string $at = '2026-03-01 09:00'): CancelBookingCommand
{
    return new CancelBookingCommand($bookingId, $at);
}

describe('errors, each on its own', function (): void {
    it('rejects unknown or blank booking ids (booking_not_found)', function (string $id): void {
        $this->cancel->handle(cancelCommand($id));
    })->throws(BookingNotFound::class)->with(['unknown' => ['b9'], 'blank' => ['']]);

    it('rejects a booking already cancelled (already_cancelled)', function (): void {
        $this->cancel->handle(cancelCommand());
        $this->cancel->handle(cancelCommand());
    })->throws(AlreadyCancelled::class);

    it('rejects a malformed cancellation moment (invalid_time, D75)', function (string $at): void {
        $this->cancel->handle(cancelCommand(at: $at));
    })->throws(InvalidTime::class)->with(['', '2026-03-01 9:00', '2026-02-30 09:00', 'tomorrow']);

    it('rejects cancelling at or after the start (too_late)', function (string $at): void {
        $this->cancel->handle(cancelCommand(at: $at));
    })->throws(TooLateToCancel::class)->with(['2026-03-02 09:00', '2026-03-02 10:00']);

    it('exposes booking_not_found as error code', function (): void {
        expect(BookingNotFound::withId('b9')->errorCode()->code())->toBe('booking_not_found');
    });
});

describe('error order when several apply', function (): void {
    function firstError(Closure $run): string
    {
        try {
            $run();
        } catch (DomainRuleViolation $violation) {
            return $violation->errorCode()->code();
        }

        return 'none';
    }

    it('reports booking_not_found before invalid_time', function (): void {
        expect(firstError(fn () => $this->cancel->handle(cancelCommand('b9', 'bad'))))->toBe('booking_not_found');
    });

    it('reports already_cancelled before invalid_time and too_late', function (string $at): void {
        $this->cancel->handle(cancelCommand());

        expect(firstError(fn () => $this->cancel->handle(cancelCommand(at: $at))))->toBe('already_cancelled');
    })->with(['malformed' => ['bad'], 'too late' => ['2026-03-02 10:00']]);

    it('reports invalid_time before too_late', function (): void {
        // A malformed moment cannot be compared with the start: it is reported as such.
        expect(firstError(fn () => $this->cancel->handle(cancelCommand(at: '2026-03-02 10:00:00'))))->toBe('invalid_time');
    });
});

describe('fee from the customer\'s plan', function (): void {
    it('asks the customer\'s plan for the fee and returns it', function (): void {
        $this->bookings->save(bookingOf('b2', 'f1', '40.00'));

        expect($this->cancel->handle(cancelCommand('b2'))->toString())->toBe('7.77');
    });

    it('charges a fee on the booking price, discount already applied', function (string $customer, string $price, string $at, string $fee): void {
        $this->bookings->save(bookingOf('b2', $customer, $price));

        expect($this->cancel->handle(cancelCommand('b2', $at))->toString())->toBe($fee);
    })->with([
        'basic, 24 h notice -> free' => ['c1', '40.00', '2026-03-01 09:00', '0.00'],
        'basic, late -> 50 %' => ['c1', '40.00', '2026-03-02 08:00', '20.00'],
        'pro, late -> 25 % of 28.30 = 7.08' => ['p1', '28.30', '2026-03-02 08:00', '7.08'],
        'enterprise, late -> free' => ['e1', '0.00', '2026-03-02 08:59', '0.00'],
    ]);
});

describe('effects', function (): void {
    it('saves the booking as cancelled with its fee and publishes BookingCancelled', function (): void {
        $this->cancel->handle(cancelCommand(at: '2026-03-02 08:00'));

        $booking = $this->bookings->find(BookingId::fromString('b1'));
        $published = $this->events->published();

        expect($booking?->status())->toBe(BookingStatus::Cancelled)
            ->and($booking?->fee()?->toString())->toBe('20.00')
            ->and($published)->toHaveCount(2) // BookingConfirmed (not pulled by the fixture) + BookingCancelled
            ->and($published[1])->toBeInstanceOf(BookingCancelled::class);
    });

    it('changes nothing and publishes nothing when it fails', function (): void {
        try {
            $this->cancel->handle(cancelCommand(at: '2026-03-02 10:00'));
        } catch (TooLateToCancel) {
        }

        expect($this->bookings->find(BookingId::fromString('b1'))?->status())->toBe(BookingStatus::Confirmed)
            ->and($this->events->published())->toBe([]);
    });

    it('treats a booking whose customer is missing as an internal error, not a spec code', function (): void {
        $this->bookings->save(bookingOf('b2', 'ghost', '40.00'));

        $this->cancel->handle(cancelCommand('b2'));
    })->throws(LogicException::class);
});
