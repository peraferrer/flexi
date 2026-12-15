<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Application\Notification\Notification;
use App\Application\Port\Notifier;
use LogicException;
use Override;

/**
 * Stands in when Api::create() gets no 'mailer': delivering is a configuration error (D83).
 */
final readonly class MissingNotifier implements Notifier
{
    #[Override]
    public function send(Notification $notification): void
    {
        throw new LogicException('No mailer configured: pass "mailer" to Api::create().');
    }
}
