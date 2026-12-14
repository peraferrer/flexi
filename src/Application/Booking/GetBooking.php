<?php

declare(strict_types=1);

namespace App\Application\Booking;

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\BookingRepository;

final readonly class GetBooking
{
    public function __construct(private BookingRepository $bookings) {}

    public function handle(string $bookingId): ?BookingView
    {
        if ($bookingId === '') {
            return null;
        }

        $booking = $this->bookings->find(BookingId::fromString($bookingId));

        return $booking instanceof Booking ? BookingView::fromBooking($booking) : null;
    }
}
