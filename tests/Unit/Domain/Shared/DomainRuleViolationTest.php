<?php

declare(strict_types=1);

use App\Domain\Booking\BookingError;
use App\Domain\Booking\BookingId;
use App\Domain\Booking\Exception\DuplicateBookingId;
use App\Domain\Booking\Exception\SlotOverlaps;
use App\Domain\Customer\CustomerError;
use App\Domain\Customer\CustomerId;
use App\Domain\Customer\Exception\CustomerAlreadyExists;
use App\Domain\Customer\Exception\CustomerNotFound;
use App\Domain\Customer\Exception\UnknownPlan;
use App\Domain\Customer\PlanCode;
use App\Domain\Room\Capacity;
use App\Domain\Room\Exception\InvalidPeople;
use App\Domain\Room\Exception\RoomAlreadyExists;
use App\Domain\Room\Exception\RoomNotFound;
use App\Domain\Room\RoomError;
use App\Domain\Room\RoomId;
use App\Domain\Shared\Exception\DomainRuleViolation;

it('exposes the spec error code and a helpful message', function (DomainRuleViolation $violation, string $code, string $message): void {
    expect($violation->errorCode()->code())->toBe($code)
        ->and($violation->getMessage())->toContain($message);
})->with([
    'duplicate booking' => [fn (): DuplicateBookingId => DuplicateBookingId::withId(BookingId::fromString('b1')), 'duplicate_id', 'b1'],
    'overlap' => [fn (): SlotOverlaps => SlotOverlaps::inRoom(RoomId::fromString('A')), 'overlap', 'A'],
    'room not found' => [fn (): RoomNotFound => RoomNotFound::withId(RoomId::fromString('Z')), 'room_not_found', 'Z'],
    'duplicate room' => [fn (): RoomAlreadyExists => RoomAlreadyExists::withId(RoomId::fromString('A')), 'duplicate_id', 'A'],
    'invalid people' => [fn (): InvalidPeople => InvalidPeople::forCapacity(7, Capacity::of(6)), 'invalid_people', '7'],
    'customer not found' => [fn (): CustomerNotFound => CustomerNotFound::withId(CustomerId::fromString('c9')), 'customer_not_found', 'c9'],
    'duplicate customer' => [fn (): CustomerAlreadyExists => CustomerAlreadyExists::withId(CustomerId::fromString('c1')), 'duplicate_id', 'c1'],
    'unknown plan' => [fn (): UnknownPlan => UnknownPlan::withCode(PlanCode::fromString('gold')), 'unknown_plan', 'gold'],
]);

it('uses the same duplicate_id code in every module (D51 trade-off)', function (): void {
    expect(BookingError::DuplicateId->code())->toBe('duplicate_id')
        ->and(CustomerError::DuplicateId->code())->toBe('duplicate_id')
        ->and(RoomError::DuplicateId->code())->toBe('duplicate_id');
});
