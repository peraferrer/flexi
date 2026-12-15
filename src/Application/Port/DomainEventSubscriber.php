<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Domain\Shared\DomainEvent;

/**
 * Reacts to published domain events (D86). Each subscriber ignores events it does not need.
 */
interface DomainEventSubscriber
{
    public function handle(DomainEvent $event): void;
}
