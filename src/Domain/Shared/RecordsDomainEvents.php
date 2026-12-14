<?php

declare(strict_types=1);

namespace App\Domain\Shared;

/**
 * Lets an aggregate record domain events; the use case pulls and publishes them
 * after the aggregate is saved.
 */
trait RecordsDomainEvents
{
    /** @var list<DomainEvent> */
    private array $events = [];

    /**
     * Returns the recorded events and forgets them, so they are published only once.
     *
     * @return list<DomainEvent>
     */
    public function pullEvents(): array
    {
        $events = $this->events;
        $this->events = [];

        return $events;
    }

    private function record(DomainEvent $event): void
    {
        $this->events[] = $event;
    }
}
