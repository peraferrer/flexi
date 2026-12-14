<?php

declare(strict_types=1);

namespace App\Infrastructure\Event;

use App\Application\Port\DomainEventPublisher;
use App\Domain\Shared\DomainEvent;
use Override;

/**
 * Keeps published events in order (D59). Subscribers arrive with notifications in step 3.
 */
final class InMemoryDomainEventPublisher implements DomainEventPublisher
{
    /** @var list<DomainEvent> */
    private array $published = [];

    #[Override]
    public function publish(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->published[] = $event;
        }
    }

    /**
     * @return list<DomainEvent>
     */
    public function published(): array
    {
        return $this->published;
    }
}
