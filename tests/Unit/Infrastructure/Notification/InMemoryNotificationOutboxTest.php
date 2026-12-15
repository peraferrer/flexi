<?php

declare(strict_types=1);

use App\Application\Notification\Notification;
use App\Application\Port\NotificationOutbox;
use App\Infrastructure\Notification\InMemoryNotificationOutbox;

it('implements the application port', function (): void {
    expect(new InMemoryNotificationOutbox)->toBeInstanceOf(NotificationOutbox::class);
});

it('starts empty', function (): void {
    expect((new InMemoryNotificationOutbox)->pending())->toBe([]);
});

it('keeps pending notifications in the order they were added, with stable keys', function (): void {
    $outbox = new InMemoryNotificationOutbox;
    $first = new Notification('booking_paid', ['booking' => 'b1', 'amount' => '40.00']);
    $second = new Notification('booking_cancelled', ['booking' => 'b1', 'fee' => '0.00']);
    $third = new Notification('booking_paid', ['booking' => 'b2', 'amount' => '10.00']);

    $outbox->add($first);
    $outbox->add($second);
    $outbox->markDelivered(array_key_first($outbox->pending()));
    $outbox->add($third);

    expect($outbox->pending())->toBe([1 => $second, 2 => $third]);
});

it('ignores marking an unknown key as delivered', function (): void {
    $outbox = new InMemoryNotificationOutbox;
    $outbox->add(new Notification('booking_paid', ['booking' => 'b1', 'amount' => '40.00']));
    $outbox->markDelivered(99);

    expect($outbox->pending())->toHaveCount(1);
});
