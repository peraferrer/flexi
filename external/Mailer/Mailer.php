<?php

declare(strict_types=1);

namespace Mailer;

/**
 * ASSUMPTION (D81): Mailer's PHP client as we expect it from the spec. The real
 * docs/mailer.md was not shared yet; when it arrives this folder is replaced and only
 * App\Infrastructure\Notification\MailerNotifier adapts to it.
 */
interface Mailer
{
    /**
     * Sends a notice such as "booking_paid" with its data.
     *
     * @param  array<string, string>  $data
     *
     * @throws MailerException when the notice could not be delivered
     */
    public function send(string $template, array $data): void;
}
