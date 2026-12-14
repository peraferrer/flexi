<?php

declare(strict_types=1);

namespace App\Domain\Plan\Pricing;

use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\Customer;
use App\Domain\Room\Room;
use Override;

/**
 * List price: hourly rate times hours (half hours count), rounded half up.
 */
final readonly class ListPrice implements PricingPolicy
{
    #[Override]
    public function price(Room $room, Customer $customer, TimeSlot $slot): Quote
    {
        return new Quote($room->hourlyRate()->multiplyByFraction($slot->halfHours(), 2));
    }
}
