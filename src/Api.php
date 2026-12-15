<?php

declare(strict_types=1);

namespace App;

use App\Application\Booking\BookingView;
use App\Application\Booking\BookRoom;
use App\Application\Booking\BookRoomCommand;
use App\Application\Booking\CancelBooking;
use App\Application\Booking\CancelBookingCommand;
use App\Application\Booking\GetBooking;
use App\Application\Booking\PayBooking;
use App\Application\Booking\PayBookingCommand;
use App\Application\Customer\RegisterCustomer;
use App\Application\Customer\RegisterCustomerCommand;
use App\Application\Notification\FlushNotifications;
use App\Application\Room\RegisterRoom;
use App\Application\Room\RegisterRoomCommand;
use App\Domain\Shared\Exception\DomainRuleViolation;
use App\Infrastructure\ApiFactory;

/**
 * Entry point used by the tests, as if it were the HTTP layer.
 *
 * No business logic lives here: each method turns plain input into a command,
 * delegates to a use case and translates the outcome into plain data.
 */
final readonly class Api
{
    public function __construct(
        private RegisterRoom $registerRoom,
        private RegisterCustomer $registerCustomer,
        private BookRoom $bookRoom,
        private GetBooking $getBooking,
        private CancelBooking $cancelBooking,
        private PayBooking $payBooking,
        private FlushNotifications $flushNotifications,
    ) {}

    /**
     * @param  array<string, mixed>  $deps
     */
    public static function create(array $deps = []): self
    {
        return ApiFactory::create($deps);
    }

    /**
     * Returns nothing, so rule violations propagate as exceptions (D54).
     */
    public function addRoom(string $roomId, int $capacity, string $hourlyRate): void
    {
        $this->registerRoom->handle(new RegisterRoomCommand($roomId, $capacity, $hourlyRate));
    }

    /**
     * @return array<string, bool|string> ['ok' => true] or ['ok' => false, 'error' => code]
     */
    public function addCustomer(string $customerId, string $plan): array
    {
        return $this->respond(function () use ($customerId, $plan): array {
            $this->registerCustomer->handle(new RegisterCustomerCommand($customerId, $plan));

            return [];
        });
    }

    /**
     * @return array<string, bool|string> ['ok' => true, 'price' => '40.00'] or ['ok' => false, 'error' => code]
     */
    public function book(
        string $bookingId,
        string $roomId,
        string $customerId,
        string $start,
        string $end,
        int $people,
    ): array {
        return $this->respond(fn (): array => [
            'price' => $this->bookRoom->handle(
                new BookRoomCommand($bookingId, $roomId, $customerId, $start, $end, $people),
            )->toString(),
        ]);
    }

    /**
     * A malformed $at is reported as invalid_time, like any other spec rule (D75).
     *
     * @return array<string, bool|string> ['ok' => true, 'fee' => '10.00'] or ['ok' => false, 'error' => code]
     */
    public function cancel(string $bookingId, string $at): array
    {
        return $this->respond(fn (): array => [
            'fee' => $this->cancelBooking->handle(new CancelBookingCommand($bookingId, $at))->toString(),
        ]);
    }

    /**
     * Paying a paid booking answers the same without charging again (D88); 'transaction'
     * is null when nothing was charged (price 0.00).
     *
     * @return array<string, bool|string|null> ['ok' => true, 'status' => 'paid', 'transaction' => 'txn_…'] or ['ok' => false, 'error' => code]
     */
    public function pay(string $bookingId): array
    {
        return $this->respond(fn (): array => [
            'status' => 'paid',
            'transaction' => $this->payBooking->handle(new PayBookingCommand($bookingId))?->toString(),
        ]);
    }

    /**
     * Sends pending notices in order and returns how many were delivered.
     */
    public function flushNotifications(): int
    {
        return $this->flushNotifications->handle();
    }

    /**
     * 'transaction' appears once paid, also after cancelling (D82); 'fee' only for
     * cancelled bookings (D73); 'payment' => 'to_verify' only after an uncertain payment
     * outcome, the trace of a charge that may have happened (D91, D94).
     *
     * @return array{room: string, customer: string, start: string, end: string, people: int, status: string, price: string, transaction?: string|null, fee?: string, payment?: string}|null
     */
    public function booking(string $bookingId): ?array
    {
        $view = $this->getBooking->handle($bookingId);

        if (! $view instanceof BookingView) {
            return null;
        }

        $booking = [
            'room' => $view->room,
            'customer' => $view->customer,
            'start' => $view->start,
            'end' => $view->end,
            'people' => $view->people,
            'status' => $view->status,
            'price' => $view->price,
        ];

        if ($view->paid) {
            $booking['transaction'] = $view->transaction;
        }

        if ($view->fee !== null) {
            $booking['fee'] = $view->fee;
        }

        if ($view->paymentToVerify) {
            $booking['payment'] = 'to_verify';
        }

        return $booking;
    }

    /**
     * Single place that maps business rule violations to the spec's error format (D66).
     *
     * @template TValue of string|null
     *
     * @param  callable(): array<string, TValue>  $action
     * @return array<string, bool|string|TValue>
     */
    private function respond(callable $action): array
    {
        try {
            return ['ok' => true, ...$action()];
        } catch (DomainRuleViolation $violation) {
            return ['ok' => false, 'error' => $violation->errorCode()->code()];
        }
    }
}
