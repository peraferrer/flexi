<?php

declare(strict_types=1);

use App\Application\Notification\FlushNotifications;
use App\Application\Notification\Notification;
use App\Infrastructure\Notification\InMemoryNotificationOutbox;
use Tests\Support\ScriptedNotifier;

beforeEach(function (): void {
    $this->outbox = new InMemoryNotificationOutbox;
    $this->notifier = new ScriptedNotifier;
    $this->flush = new FlushNotifications($this->outbox, $this->notifier);
});

function paidNotice(string $booking): Notification
{
    return new Notification('booking_paid', ['booking' => $booking, 'amount' => '40.00']);
}

/**
 * @return list<string>
 */
function bookingsOf(array $notifications): array
{
    return array_values(array_map(static fn (Notification $n): string => $n->data['booking'], $notifications));
}

it('delivers nothing when nothing is pending', function (): void {
    expect($this->flush->handle())->toBe(0);
});

it('delivers pending notifications in order and returns how many were delivered', function (): void {
    $this->outbox->add(paidNotice('b1'));
    $this->outbox->add(paidNotice('b2'));

    expect($this->flush->handle())->toBe(2)
        ->and(bookingsOf($this->notifier->sent))->toBe(['b1', 'b2'])
        ->and($this->outbox->pending())->toBe([]);
});

it('never delivers a notification twice', function (): void {
    $this->outbox->add(paidNotice('b1'));
    $this->flush->handle();

    expect($this->flush->handle())->toBe(0)
        ->and($this->notifier->sent)->toHaveCount(1);
});

it('keeps a failed notification pending and goes on with the rest', function (): void {
    $this->outbox->add(paidNotice('b1'));
    $this->outbox->add(paidNotice('b2'));
    $this->outbox->add(paidNotice('b3'));

    $this->notifier->failFor('b2');

    expect($this->flush->handle())->toBe(2)
        ->and(bookingsOf($this->notifier->sent))->toBe(['b1', 'b3'])
        ->and(bookingsOf($this->outbox->pending()))->toBe(['b2']);
});

it('retries a failed notification first on the next flush, keeping its place', function (): void {
    $this->outbox->add(paidNotice('b1'));
    $this->notifier->failFor('b1');
    $this->flush->handle();

    $this->outbox->add(paidNotice('b2'));
    $this->notifier->failFor();

    expect($this->flush->handle())->toBe(2)
        ->and(bookingsOf($this->notifier->sent))->toBe(['b1', 'b2']);
});

it('delivers none and keeps all pending when the mailer is down', function (): void {
    $this->outbox->add(paidNotice('b1'));
    $this->outbox->add(paidNotice('b2'));

    $this->notifier->failFor('b1', 'b2');

    expect($this->flush->handle())->toBe(0)
        ->and(bookingsOf($this->outbox->pending()))->toBe(['b1', 'b2']);
});
