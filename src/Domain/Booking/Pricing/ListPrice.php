<?php

declare(strict_types=1);

namespace App\Domain\Booking\Pricing;

use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\Customer;
use App\Domain\Room\Room;
use App\Domain\Shared\Money;
use Override;

/**
 * List price: hourly rate times hours (half hours count), rounded half up.
 */
final readonly class ListPrice implements PricingPolicy
{
    #[Override]
    public function price(Room $room, Customer $customer, TimeSlot $slot): Money
    {
        return $room->hourlyRate()->multiplyByFraction($slot->halfHours(), 2);
    }
}
