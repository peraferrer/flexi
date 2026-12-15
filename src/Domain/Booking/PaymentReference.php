<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Domain\Shared\StringIdentifier;

/**
 * Idempotency key of one payment attempt of a booking, such as "b1#2" (D90). Gateways
 * answer a used key with its first result, so a retry after a rejection needs a new one,
 * while a retry after an uncertain outcome must reuse it.
 */
final readonly class PaymentReference
{
    use StringIdentifier;
}
