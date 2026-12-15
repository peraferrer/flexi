<?php

declare(strict_types=1);

namespace App\Infrastructure\Event;

use App\Application\Port\DomainEventPublisher;
use App\Application\Port\DomainEventSubscriber;
use App\Domain\Shared\DomainEvent;
use Override;

/**
 * Keeps published events in order (D59) and hands each one to every subscriber, in
 * order, synchronously (D86).
 */
final class InMemoryDomainEventPublisher implements DomainEventPublisher
{
    /** @var list<DomainEvent> */
    private array $published = [];

    /** @var list<DomainEventSubscriber> */
    private readonly array $subscribers;

    public function __construct(DomainEventSubscriber ...$subscribers)
    {
        $this->subscribers = array_values($subscribers);
    }

    #[Override]
    public function publish(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->published[] = $event;

            foreach ($this->subscribers as $subscriber) {
                $subscriber->handle($event);
            }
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
