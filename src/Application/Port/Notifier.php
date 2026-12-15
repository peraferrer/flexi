<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Application\Notification\Notification;
use App\Application\Notification\NotificationFailed;

/**
 * Output port to deliver a notification (D36). The adapter wraps the Mailer client (D81).
 */
interface Notifier
{
    /**
     * @throws NotificationFailed when the notification could not be delivered
     */
    public function send(Notification $notification): void;
}
