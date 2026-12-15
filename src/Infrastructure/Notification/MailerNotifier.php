<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Application\Notification\Notification;
use App\Application\Notification\NotificationFailed;
use App\Application\Port\Notifier;
use Mailer\Mailer;
use Mailer\MailerException;
use Override;

/**
 * Adapts the Mailer client (not modified) to the Notifier port. ASSUMPTION (D81): written
 * against the assumed client in external/Mailer. Only the mailer's own failure is caught:
 * anything else is a bug and must surface.
 */
final readonly class MailerNotifier implements Notifier
{
    public function __construct(private Mailer $mailer) {}

    #[Override]
    public function send(Notification $notification): void
    {
        try {
            $this->mailer->send($notification->type, $notification->data);
        } catch (MailerException $failure) {
            throw new NotificationFailed(sprintf('Mailer could not deliver "%s".', $notification->type), previous: $failure);
        }
    }
}
