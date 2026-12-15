<?php

declare(strict_types=1);

namespace App\Application\Notification;

use App\Application\Port\NotificationOutbox;
use App\Application\Port\Notifier;

final readonly class FlushNotifications
{
    public function __construct(
        private NotificationOutbox $outbox,
        private Notifier $notifier,
    ) {}

    /**
     * Delivers pending notifications in order and returns how many were delivered. A failed
     * one stays pending, keeping its place, and the rest go on; a delivered one is never
     * sent again.
     */
    public function handle(): int
    {
        $delivered = 0;

        foreach ($this->outbox->pending() as $key => $notification) {
            try {
                $this->notifier->send($notification);
            } catch (NotificationFailed) {
                continue;
            }

            $this->outbox->markDelivered($key);
            $delivered++;
        }

        return $delivered;
    }
}
