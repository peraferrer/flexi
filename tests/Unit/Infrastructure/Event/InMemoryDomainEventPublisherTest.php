<?php

declare(strict_types=1);

use App\Application\Port\DomainEventPublisher;
use App\Infrastructure\Event\InMemoryDomainEventPublisher;

it('implements the application port', function (): void {
    expect(new InMemoryDomainEventPublisher)->toBeInstanceOf(DomainEventPublisher::class);
});

it('keeps published events in order (D59)', function (): void {
    $publisher = new InMemoryDomainEventPublisher;
    $first = bookingFor('b1', 'A')->pullEvents()[0];
    $second = bookingFor('b2', 'B')->pullEvents()[0];

    $publisher->publish($first);
    $publisher->publish($second);

    expect($publisher->published())->toBe([$first, $second]);
});

it('starts empty', function (): void {
    expect((new InMemoryDomainEventPublisher)->published())->toBe([]);
});

it('hands every event to each subscriber, in order (D86)', function (): void {
    $subscriber = new class implements App\Application\Port\DomainEventSubscriber
    {
        /** @var list<App\Domain\Shared\DomainEvent> */
        public array $handled = [];

        public function handle(App\Domain\Shared\DomainEvent $event): void
        {
            $this->handled[] = $event;
        }
    };
    $first = bookingFor('b1', 'A')->pullEvents()[0];
    $second = bookingFor('b2', 'B')->pullEvents()[0];

    $publisher = new InMemoryDomainEventPublisher($subscriber, $subscriber);
    $publisher->publish($first, $second);

    expect($subscriber->handled)->toBe([$first, $first, $second, $second])
        ->and($publisher->published())->toBe([$first, $second]);
});
