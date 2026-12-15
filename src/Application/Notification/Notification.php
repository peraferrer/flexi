<?php

declare(strict_types=1);

namespace App\Application\Notification;

/**
 * A notice for the customer, such as booking_paid with ['booking' => 'b1', 'amount' => '40.00'].
 */
final readonly class Notification
{
    /**
     * @param  array<string, string>  $data
     */
    public function __construct(
        public string $type,
        public array $data,
    ) {}
}
