<?php

declare(strict_types=1);

namespace App\Domain\Plan\Pricing;

use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\Customer;
use App\Domain\Room\Room;

/**
 * Extension point for pricing (D35). Receives the customer because the price depends
 * on the customer's plan (D58), and returns a Quote with the included hours consumed (D78).
 * Booking data comes as parameters; anything else a strategy needs comes through its
 * constructor, so this signature stays stable when plans are added (D79).
 */
interface PricingPolicy
{
    public function price(Room $room, Customer $customer, TimeSlot $slot): Quote;
}
