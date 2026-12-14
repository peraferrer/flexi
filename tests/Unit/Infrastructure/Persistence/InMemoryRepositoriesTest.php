<?php

declare(strict_types=1);

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\BookingRepository;
use App\Domain\Booking\TimeSlot;
use App\Domain\Customer\Customer;
use App\Domain\Customer\CustomerId;
use App\Domain\Customer\CustomerRepository;
use App\Domain\Customer\PlanCode;
use App\Domain\Room\Capacity;
use App\Domain\Room\Room;
use App\Domain\Room\RoomId;
use App\Domain\Room\RoomRepository;
use App\Domain\Shared\Money;
use App\Infrastructure\Persistence\InMemoryBookingRepository;
use App\Infrastructure\Persistence\InMemoryCustomerRepository;
use App\Infrastructure\Persistence\InMemoryRoomRepository;

describe('rooms', function (): void {
    it('implements the domain port', function (): void {
        expect(new InMemoryRoomRepository)->toBeInstanceOf(RoomRepository::class);
    });

    it('finds saved rooms by id and returns null when absent (D56)', function (): void {
        $repository = new InMemoryRoomRepository;
        $room = Room::register(RoomId::fromString('A'), Capacity::of(6), Money::fromString('20.00'));
        $repository->save($room);

        expect($repository->find(RoomId::fromString('A')))->toBe($room)
            ->and($repository->find(RoomId::fromString('B')))->toBeNull();
    });
});

describe('customers', function (): void {
    it('implements the domain port', function (): void {
        expect(new InMemoryCustomerRepository)->toBeInstanceOf(CustomerRepository::class);
    });

    it('finds saved customers by id and returns null when absent', function (): void {
        $repository = new InMemoryCustomerRepository;
        $customer = Customer::register(CustomerId::fromString('c1'), PlanCode::fromString('basic'));
        $repository->save($customer);

        expect($repository->find(CustomerId::fromString('c1')))->toBe($customer)
            ->and($repository->find(CustomerId::fromString('c2')))->toBeNull();
    });
});

describe('bookings', function (): void {
    it('implements the domain port', function (): void {
        expect(new InMemoryBookingRepository)->toBeInstanceOf(BookingRepository::class);
    });

    it('finds saved bookings by id and returns null when absent', function (): void {
        $repository = new InMemoryBookingRepository;
        $booking = bookingFor('b1', 'A');
        $repository->save($booking);

        expect($repository->find(BookingId::fromString('b1')))->toBe($booking)
            ->and($repository->find(BookingId::fromString('b2')))->toBeNull();
    });

    it('lists the bookings of a room only, in insertion order (D57)', function (): void {
        $repository = new InMemoryBookingRepository;
        $first = bookingFor('b1', 'A');
        $other = bookingFor('b2', 'B');
        $second = bookingFor('b3', 'A', '2026-03-02 12:00', '2026-03-02 13:00');

        $repository->save($first);
        $repository->save($other);
        $repository->save($second);

        expect($repository->forRoom(RoomId::fromString('A')))->toBe([$first, $second])
            ->and($repository->forRoom(RoomId::fromString('C')))->toBe([]);
    });

    it('lists the bookings of a customer only, in insertion order', function (): void {
        $repository = new InMemoryBookingRepository;
        $mine = bookingFor('b1', 'A');
        $theirs = Booking::confirm(
            BookingId::fromString('b2'),
            RoomId::fromString('A'),
            CustomerId::fromString('c2'),
            TimeSlot::fromStrings('2026-03-02 12:00', '2026-03-02 13:00'),
            2,
            Money::fromString('20.00'),
        );
        $alsoMine = bookingFor('b3', 'B');

        $repository->save($mine);
        $repository->save($theirs);
        $repository->save($alsoMine);

        expect($repository->forCustomer(CustomerId::fromString('c1')))->toBe([$mine, $alsoMine])
            ->and($repository->forCustomer(CustomerId::fromString('c9')))->toBe([]);
    });
});
