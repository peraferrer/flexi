<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Application\Notification\Notification;

/**
 * Notifications waiting to be delivered (outbox, D86): pay and cancel only queue them,
 * so they answer even when the mailer is down.
 */
interface NotificationOutbox
{
    public function add(Notification $notification): void;

    /**
     * Pending notifications in the order they were added, by stable key.
     *
     * @return array<int, Notification>
     */
    public function pending(): array;

    public function markDelivered(int $key): void;
}
