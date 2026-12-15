<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Notification\Notification;
use App\Application\Notification\NotificationFailed;
use App\Application\Port\Notifier;
use Override;

/**
 * Notifier double for use case tests: delivers and records notifications, failing for the
 * bookings it is told to.
 */
final class ScriptedNotifier implements Notifier
{
    /** @var list<Notification> */
    public array $sent = [];

    /** @var list<string> */
    private array $failingBookings = [];

    public function failFor(string ...$bookingIds): self
    {
        $this->failingBookings = $bookingIds;

        return $this;
    }

    #[Override]
    public function send(Notification $notification): void
    {
        if (in_array($notification->data['booking'] ?? null, $this->failingBookings, true)) {
            throw new NotificationFailed('Scripted failure.');
        }

        $this->sent[] = $notification;
    }
}
