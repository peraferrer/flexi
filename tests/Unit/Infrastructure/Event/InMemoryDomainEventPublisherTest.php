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
