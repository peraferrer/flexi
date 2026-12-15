<?php

declare(strict_types=1);

namespace PayFlow;

/**
 * ASSUMPTION (D81): outcome of a charge PayFlow answered: approved with a transaction id,
 * or rejected.
 */
final readonly class ChargeResult
{
    public function __construct(
        public bool $approved,
        public ?string $transactionId = null,
    ) {}
}
