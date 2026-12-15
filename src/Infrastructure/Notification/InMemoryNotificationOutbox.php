<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Application\Notification\Notification;
use App\Application\Port\NotificationOutbox;
use Override;

final class InMemoryNotificationOutbox implements NotificationOutbox
{
    /** @var array<int, Notification> */
    private array $pending = [];

    private int $nextKey = 0;

    #[Override]
    public function add(Notification $notification): void
    {
        $this->pending[$this->nextKey++] = $notification;
    }

    #[Override]
    public function pending(): array
    {
        return $this->pending;
    }

    #[Override]
    public function markDelivered(int $key): void
    {
        unset($this->pending[$key]);
    }
}
