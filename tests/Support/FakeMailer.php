<?php

declare(strict_types=1);

namespace Tests\Support;

use Mailer\Mailer;
use Mailer\MailerException;
use Override;

/**
 * In-memory Mailer for tests, following the assumed contract (D81): records what it
 * delivers, and can be down or fail for given bookings.
 */
final class FakeMailer implements Mailer
{
    /** @var list<array{template: string, data: array<string, string>}> */
    public array $sent = [];

    /** @var list<string> */
    private array $failingBookings = [];

    private bool $down = false;

    public function down(): self
    {
        $this->down = true;

        return $this;
    }

    public function up(): self
    {
        $this->down = false;
        $this->failingBookings = [];

        return $this;
    }

    public function failFor(string ...$bookingIds): self
    {
        $this->failingBookings = $bookingIds;

        return $this;
    }

    #[Override]
    public function send(string $template, array $data): void
    {
        if ($this->down || in_array($data['booking'] ?? null, $this->failingBookings, true)) {
            throw new MailerException('Mailer is unavailable.');
        }

        $this->sent[] = ['template' => $template, 'data' => $data];
    }
}
