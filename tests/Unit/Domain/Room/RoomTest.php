<?php

declare(strict_types=1);

use App\Domain\Room\Capacity;
use App\Domain\Room\Room;
use App\Domain\Room\RoomId;
use App\Domain\Shared\Money;

function roomA(): Room
{
    return Room::register(RoomId::fromString('A'), Capacity::of(6), Money::fromString('20.00'));
}

it('is registered with its id, capacity and hourly rate', function (): void {
    $room = roomA();

    expect($room->id()->toString())->toBe('A')
        ->and($room->capacity()->value())->toBe(6)
        ->and($room->hourlyRate()->toString())->toBe('20.00');
});

it('accepts people by delegating to its capacity', function (): void {
    expect(roomA()->accepts(6))->toBeTrue()
        ->and(roomA()->accepts(7))->toBeFalse()
        ->and(roomA()->accepts(0))->toBeFalse();
});

it('rejects a zero hourly rate (D38)', function (): void {
    Room::register(RoomId::fromString('A'), Capacity::of(6), Money::zero());
})->throws(InvalidArgumentException::class);
