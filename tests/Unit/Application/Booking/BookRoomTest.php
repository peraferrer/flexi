<?php

declare(strict_types=1);

use App\Application\Booking\BookRoom;
use App\Application\Booking\BookRoomCommand;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\Event\BookingConfirmed;
use App\Domain\Booking\Exception\DuplicateBookingId;
use App\Domain\Booking\Exception\InvalidTime;
use App\Domain\Booking\Exception\SlotOverlaps;
use App\Domain\Booking\Specification\SlotIsAvailable;
use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\Customer;
use App\Domain\Customer\CustomerId;
use App\Domain\Customer\Exception\CustomerNotFound;
use App\Domain\Customer\PlanCode;
use App\Domain\Plan\Pricing\PricingPolicy;
use App\Domain\Plan\Pricing\Quote;
use App\Domain\Room\Capacity;
use App\Domain\Room\Exception\InvalidPeople;
use App\Domain\Room\Exception\RoomNotFound;
use App\Domain\Room\Room;
use App\Domain\Room\RoomId;
use App\Domain\Shared\Exception\DomainRuleViolation;
use App\Domain\Shared\Money;
use App\Infrastructure\Event\InMemoryDomainEventPublisher;
use App\Infrastructure\Persistence\InMemoryBookingRepository;
use App\Infrastructure\Persistence\InMemoryCustomerRepository;
use App\Infrastructure\Persistence\InMemoryRoomRepository;

beforeEach(function (): void {
    $this->rooms = new InMemoryRoomRepository;
    $this->customers = new InMemoryCustomerRepository;
    $this->bookings = new InMemoryBookingRepository;
    $this->events = new InMemoryDomainEventPublisher;

    $this->rooms->save(Room::register(RoomId::fromString('A'), Capacity::of(6), Money::fromString('20.00')));
    $this->customers->save(Customer::register(CustomerId::fromString('c1'), PlanCode::fromString('basic')));

    $this->bookRoom = new BookRoom(
        $this->bookings,
        $this->rooms,
        $this->customers,
        new SlotIsAvailable($this->bookings),
        planCatalog('basic', plan('flat', new class implements PricingPolicy
        {
            public function price(Room $room, Customer $customer, TimeSlot $slot): Quote
            {
                return new Quote(Money::fromString('1.00'), 2);
            }
        })),
        $this->events,
    );
});

function bookCommand(array $overrides = []): BookRoomCommand
{
    $data = array_merge([
        'bookingId' => 'b1',
        'roomId' => 'A',
        'customerId' => 'c1',
        'start' => '2026-03-02 09:00',
        'end' => '2026-03-02 11:00',
        'people' => 4,
    ], $overrides);

    return new BookRoomCommand(
        $data['bookingId'],
        $data['roomId'],
        $data['customerId'],
        $data['start'],
        $data['end'],
        $data['people'],
    );
}

it('confirms the booking, stores it and returns the list price', function (): void {
    $price = $this->bookRoom->handle(bookCommand());

    $booking = $this->bookings->find(BookingId::fromString('b1'));

    expect($price->toString())->toBe('40.00')
        ->and($booking)->not->toBeNull()
        ->and($booking?->people())->toBe(4)
        ->and($booking?->price()->toString())->toBe('40.00');
});

it('prices with the strategy of the customer\'s plan and keeps the included hours it consumed', function (): void {
    $this->customers->save(Customer::register(CustomerId::fromString('c2'), PlanCode::fromString('flat')));

    $price = $this->bookRoom->handle(bookCommand(['customerId' => 'c2']));
    $booking = $this->bookings->find(BookingId::fromString('b1'));

    expect($price->toString())->toBe('1.00')
        ->and($booking?->price()->toString())->toBe('1.00')
        ->and($booking?->includedHalfHours())->toBe(2);
});

it('keeps list price and no included hours for a basic customer', function (): void {
    $this->bookRoom->handle(bookCommand());

    expect($this->bookings->find(BookingId::fromString('b1'))?->includedHalfHours())->toBe(0);
});

it('publishes the BookingConfirmed event once', function (): void {
    $this->bookRoom->handle(bookCommand());

    expect($this->events->published())->toHaveCount(1)
        ->and($this->events->published()[0])->toBeInstanceOf(BookingConfirmed::class);
});

it('rejects each rule violation', function (array $overrides, string $exception): void {
    $this->bookRoom->handle(bookCommand(['bookingId' => 'existing', 'start' => '2026-03-02 12:00', 'end' => '2026-03-02 14:00']));

    expect(fn (): Money => $this->bookRoom->handle(bookCommand($overrides)))->toThrow($exception);
})->with([
    'duplicate_id' => [['bookingId' => 'existing'], DuplicateBookingId::class],
    'room_not_found' => [['roomId' => 'Z'], RoomNotFound::class],
    'customer_not_found' => [['customerId' => 'c9'], CustomerNotFound::class],
    'invalid_time' => [['start' => '2026-03-02 07:30'], InvalidTime::class],
    'invalid_people: zero' => [['people' => 0], InvalidPeople::class],
    'invalid_people: over capacity' => [['people' => 7], InvalidPeople::class],
    'overlap' => [['start' => '2026-03-02 13:00', 'end' => '2026-03-02 15:00'], SlotOverlaps::class],
]);

it('returns the first error in spec order when several apply', function (array $overrides, string $code): void {
    $this->bookRoom->handle(bookCommand(['bookingId' => 'existing']));

    try {
        $this->bookRoom->handle(bookCommand($overrides));
        $this->fail('Expected a rule violation');
    } catch (DomainRuleViolation $violation) {
        expect($violation->errorCode()->code())->toBe($code);
    }
})->with([
    'duplicate_id before room_not_found' => [['bookingId' => 'existing', 'roomId' => 'Z'], 'duplicate_id'],
    'room_not_found before customer_not_found' => [['bookingId' => 'b2', 'roomId' => 'Z', 'customerId' => 'c9'], 'room_not_found'],
    'customer_not_found before invalid_time' => [['bookingId' => 'b2', 'customerId' => 'c9', 'start' => 'bad'], 'customer_not_found'],
    'invalid_time before invalid_people' => [['bookingId' => 'b2', 'start' => '2026-03-02 07:30', 'people' => 9], 'invalid_time'],
    'invalid_people before overlap' => [['bookingId' => 'b2', 'people' => 9], 'invalid_people'],
]);

it('treats blank room and customer ids as not found (D62)', function (array $overrides, string $code): void {
    try {
        $this->bookRoom->handle(bookCommand($overrides));
        $this->fail('Expected a rule violation');
    } catch (DomainRuleViolation $violation) {
        expect($violation->errorCode()->code())->toBe($code);
    }
})->with([
    'blank room' => [['roomId' => ''], 'room_not_found'],
    'blank customer' => [['customerId' => ''], 'customer_not_found'],
]);

it('rejects a blank booking id as corrupt input (D62)', function (): void {
    $this->bookRoom->handle(bookCommand(['bookingId' => '']));
})->throws(InvalidArgumentException::class);

it('stores nothing and publishes nothing when rejected', function (): void {
    expect(fn (): Money => $this->bookRoom->handle(bookCommand(['people' => 7])))->toThrow(InvalidPeople::class)
        ->and($this->bookings->find(BookingId::fromString('b1')))->toBeNull()
        ->and($this->events->published())->toBe([]);
});
