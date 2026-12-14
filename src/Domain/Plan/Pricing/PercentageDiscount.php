<?php

declare(strict_types=1);

namespace App\Domain\Plan\Pricing;

use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\Customer;
use App\Domain\Room\Room;
use InvalidArgumentException;
use Override;

/**
 * List price minus a rounded percentage (spec formula, e.g. pro: 15 %).
 */
final readonly class PercentageDiscount implements PricingPolicy
{
    public function __construct(private int $percent)
    {
        if ($percent < 0 || $percent > 100) {
            throw new InvalidArgumentException("Discount must be between 0 and 100, got {$percent}.");
        }
    }

    #[Override]
    public function price(Room $room, Customer $customer, TimeSlot $slot): Quote
    {
        return new Quote((new ListPrice)->price($room, $customer, $slot)->price->discountedBy($this->percent));
    }
}
