<?php

declare(strict_types=1);

use App\Application\Notification\Notification;
use App\Application\Notification\NotificationFailed;
use App\Application\Port\Notifier;
use App\Infrastructure\Notification\MailerNotifier;
use Mailer\MailerException;
use Tests\Support\FakeMailer;

it('implements the application port', function (): void {
    expect(new MailerNotifier(new FakeMailer))->toBeInstanceOf(Notifier::class);
});

it('sends the notification type as template with its data', function (): void {
    $mailer = new FakeMailer;

    (new MailerNotifier($mailer))->send(new Notification('booking_paid', ['booking' => 'b1', 'amount' => '40.00']));

    expect($mailer->sent)->toBe([['template' => 'booking_paid', 'data' => ['booking' => 'b1', 'amount' => '40.00']]]);
});

it('translates a mailer failure into NotificationFailed, keeping the cause', function (): void {
    try {
        (new MailerNotifier((new FakeMailer)->down()))->send(new Notification('booking_paid', ['booking' => 'b1']));
        $this->fail('NotificationFailed expected');
    } catch (NotificationFailed $failure) {
        expect($failure->getPrevious())->toBeInstanceOf(MailerException::class);
    }
});
