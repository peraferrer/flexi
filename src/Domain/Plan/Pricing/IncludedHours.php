<?php

declare(strict_types=1);

namespace App\Domain\Plan\Pricing;

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingRepository;
use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\Customer;
use App\Domain\Room\Room;
use InvalidArgumentException;
use Override;

/**
 * Hours included per calendar month (month of the start date), consumed by half hour
 * in booking order (D72); the excess is charged at the hourly rate, rounded, minus a
 * percentage (e.g. enterprise: 10 h, 10 %). Monthly usage is derived from the included
 * half hours each booking stored (D77), so cancelling gives them back by itself.
 */
final readonly class IncludedHours implements PricingPolicy
{
    private const string MONTH = 'Y-m';

    public function __construct(
        private BookingRepository $bookings,
        private int $hoursPerMonth,
        private int $excessDiscountPercent,
    ) {
        if ($hoursPerMonth < 0) {
            throw new InvalidArgumentException("Included hours cannot be negative, got {$hoursPerMonth}.");
        }

        if ($excessDiscountPercent < 0 || $excessDiscountPercent > 100) {
            throw new InvalidArgumentException("Discount must be between 0 and 100, got {$excessDiscountPercent}.");
        }
    }

    #[Override]
    public function price(Room $room, Customer $customer, TimeSlot $slot): Quote
    {
        $available = max(0, $this->hoursPerMonth * 2 - $this->usedHalfHours($customer, $slot));
        $included = min($available, $slot->halfHours());
        $excess = $slot->halfHours() - $included;

        $price = $room->hourlyRate()
            ->multiplyByFraction($excess, 2)
            ->discountedBy($this->excessDiscountPercent);

        return new Quote($price, $included);
    }

    private function usedHalfHours(Customer $customer, TimeSlot $slot): int
    {
        $month = $slot->start()->format(self::MONTH);

        return array_sum(array_map(
            static fn (Booking $booking): int => $booking->isActive()
                && $booking->slot()->start()->format(self::MONTH) === $month
                ? $booking->includedHalfHours()
                : 0,
            $this->bookings->forCustomer($customer->id()),
        ));
    }
}
