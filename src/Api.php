<?php

declare(strict_types=1);

namespace App;

use App\Application\Booking\BookingView;
use App\Application\Booking\BookRoom;
use App\Application\Booking\BookRoomCommand;
use App\Application\Booking\GetBooking;
use App\Application\Customer\RegisterCustomer;
use App\Application\Customer\RegisterCustomerCommand;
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
     * @return array{room: string, customer: string, start: string, end: string, people: int, status: string, price: string}|null
     */
    public function booking(string $bookingId): ?array
    {
        $view = $this->getBooking->handle($bookingId);

        if (! $view instanceof BookingView) {
            return null;
        }

        return [
            'room' => $view->room,
            'customer' => $view->customer,
            'start' => $view->start,
            'end' => $view->end,
            'people' => $view->people,
            'status' => $view->status,
            'price' => $view->price,
        ];
    }

    /**
     * Single place that maps business rule violations to the spec's error format (D66).
     *
     * @param  callable(): array<string, string>  $action
     * @return array<string, bool|string>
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
