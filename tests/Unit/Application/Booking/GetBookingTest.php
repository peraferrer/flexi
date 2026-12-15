<?php

declare(strict_types=1);

use App\Application\Booking\BookingView;
use App\Application\Booking\GetBooking;
use App\Domain\Booking\BookingDateTime;
use App\Domain\Booking\TransactionId;
use App\Domain\Shared\Money;
use App\Infrastructure\Persistence\InMemoryBookingRepository;

it('returns a read model with formatted data (D61)', function (): void {
    $bookings = new InMemoryBookingRepository;
    $bookings->save(bookingFor('b1', 'A'));

    $view = (new GetBooking($bookings))->handle('b1');

    expect($view)->toBeInstanceOf(BookingView::class)
        ->and($view?->room)->toBe('A')
        ->and($view?->customer)->toBe('c1')
        ->and($view?->start)->toBe('2026-03-02 09:00')
        ->and($view?->end)->toBe('2026-03-02 11:00')
        ->and($view?->people)->toBe(2)
        ->and($view?->status)->toBe('confirmed')
        ->and($view?->price)->toBe('40.00')
        ->and($view?->fee)->toBeNull()
        ->and($view?->paid)->toBeFalse()
        ->and($view?->transaction)->toBeNull();
});

it('shows the fee only once the booking is cancelled (D73)', function (): void {
    $bookings = new InMemoryBookingRepository;
    $booking = bookingFor('b1', 'A');
    $booking->cancel(BookingDateTime::parse('2026-03-02 08:00'), Money::fromString('20.00'));

    $bookings->save($booking);

    $view = (new GetBooking($bookings))->handle('b1');

    expect($view?->status)->toBe('cancelled')
        ->and($view?->fee)->toBe('20.00');
});

it('returns null for unknown or blank ids', function (string $id): void {
    expect((new GetBooking(new InMemoryBookingRepository))->handle($id))->toBeNull();
})->with(['unknown' => ['b9'], 'blank' => ['']]);

it('shows the transaction once paid, also after cancelling (D82)', function (bool $cancelled): void {
    $bookings = new InMemoryBookingRepository;
    $booking = bookingFor('b1', 'A');
    $booking->markPaid(TransactionId::fromString('txn_1'));

    if ($cancelled) {
        $booking->cancel(BookingDateTime::parse('2026-03-02 08:00'), Money::fromString('20.00'));
    }

    $bookings->save($booking);

    $view = (new GetBooking($bookings))->handle('b1');

    expect($view?->status)->toBe($cancelled ? 'cancelled' : 'paid')
        ->and($view?->paid)->toBeTrue()
        ->and($view?->transaction)->toBe('txn_1');
})->with(['paid' => [false], 'paid then cancelled' => [true]]);

it('flags a payment to verify after an uncertain outcome, also once cancelled (D91, D94)', function (bool $cancelled): void {
    $bookings = new InMemoryBookingRepository;
    $booking = bookingFor('b1', 'A');
    $booking->paymentOutcomeUnknown();

    if ($cancelled) {
        $booking->cancel(BookingDateTime::parse('2026-03-02 08:00'), Money::fromString('20.00'));
    }

    $bookings->save($booking);

    expect((new GetBooking($bookings))->handle('b1')?->paymentToVerify)->toBeTrue();
})->with(['confirmed' => [false], 'cancelled' => [true]]);

it('does not flag bookings without an uncertain payment', function (): void {
    $bookings = new InMemoryBookingRepository;
    $bookings->save(bookingFor('b1', 'A'));

    expect((new GetBooking($bookings))->handle('b1')?->paymentToVerify)->toBeFalse();
});
