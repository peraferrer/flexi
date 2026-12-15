<?php

declare(strict_types=1);

use App\Application\Notification\Notification;
use App\Application\Notification\QueueBookingNotifications;
use App\Application\Port\DomainEventSubscriber;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\Event\BookingCancelled;
use App\Domain\Booking\Event\BookingPaid;
use App\Domain\Customer\CustomerId;
use App\Domain\Shared\Money;
use App\Infrastructure\Notification\InMemoryNotificationOutbox;

beforeEach(function (): void {
    $this->outbox = new InMemoryNotificationOutbox;
    $this->subscriber = new QueueBookingNotifications($this->outbox);
});

it('is a domain event subscriber (D86)', function (): void {
    expect($this->subscriber)->toBeInstanceOf(DomainEventSubscriber::class);
});

it('queues booking_paid with the booking and the amount', function (): void {
    $this->subscriber->handle(new BookingPaid(BookingId::fromString('b1'), CustomerId::fromString('c1'), Money::fromString('40.00')));

    expect(array_values($this->outbox->pending()))
        ->toEqual([new Notification('booking_paid', ['booking' => 'b1', 'amount' => '40.00'])]);
});

it('queues booking_cancelled with the booking and the fee', function (): void {
    $this->subscriber->handle(new BookingCancelled(BookingId::fromString('b1'), CustomerId::fromString('c1'), Money::zero()));

    expect(array_values($this->outbox->pending()))
        ->toEqual([new Notification('booking_cancelled', ['booking' => 'b1', 'fee' => '0.00'])]);
});

it('ignores events without a notice, such as BookingConfirmed', function (): void {
    $this->subscriber->handle(bookingFor('b1', 'A')->pullEvents()[0]);

    expect($this->outbox->pending())->toBe([]);
});
