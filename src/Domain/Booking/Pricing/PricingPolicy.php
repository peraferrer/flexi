<?php

declare(strict_types=1);

namespace App\Domain\Booking\Pricing;

use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\Customer;
use App\Domain\Room\Room;
use App\Domain\Shared\Money;

/**
 * Extension point for pricing (D35). Receives the customer because the spec makes
 * the price depend on the customer's plan in step 2 (D58).
 */
interface PricingPolicy
{
    public function price(Room $room, Customer $customer, TimeSlot $slot): Money;
}
