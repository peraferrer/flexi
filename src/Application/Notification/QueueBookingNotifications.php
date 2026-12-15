<?php

declare(strict_types=1);

namespace App\Application\Notification;

use App\Application\Port\DomainEventSubscriber;
use App\Application\Port\NotificationOutbox;
use App\Domain\Booking\Event\BookingCancelled;
use App\Domain\Booking\Event\BookingPaid;
use App\Domain\Shared\DomainEvent;
use Override;

/**
 * Turns booking events into pending notifications (D86), so use cases never know about them.
 */
final readonly class QueueBookingNotifications implements DomainEventSubscriber
{
    public function __construct(private NotificationOutbox $outbox) {}

    #[Override]
    public function handle(DomainEvent $event): void
    {
        $notification = match (true) {
            $event instanceof BookingPaid => new Notification('booking_paid', [
                'booking' => $event->bookingId->toString(),
                'amount' => $event->amount->toString(),
            ]),
            $event instanceof BookingCancelled => new Notification('booking_cancelled', [
                'booking' => $event->bookingId->toString(),
                'fee' => $event->fee->toString(),
            ]),
            default => null,
        };

        if ($notification instanceof Notification) {
            $this->outbox->add($notification);
        }
    }
}
