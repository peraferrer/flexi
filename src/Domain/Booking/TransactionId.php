<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Domain\Shared\StringIdentifier;

/**
 * Identifies the payment gateway's charge of a booking, such as "txn_…".
 */
final readonly class TransactionId
{
    use StringIdentifier;
}
