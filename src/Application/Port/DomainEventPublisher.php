<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Domain\Shared\DomainEvent;

/**
 * Output port: use cases publish the events recorded by aggregates (D31, D36).
 */
interface DomainEventPublisher
{
    public function publish(DomainEvent ...$events): void;
}
