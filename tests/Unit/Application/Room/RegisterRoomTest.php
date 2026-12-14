<?php

declare(strict_types=1);

use App\Application\Room\RegisterRoom;
use App\Application\Room\RegisterRoomCommand;
use App\Domain\Room\Exception\RoomAlreadyExists;
use App\Domain\Room\RoomId;
use App\Infrastructure\Persistence\InMemoryRoomRepository;

it('registers a room', function (): void {
    $rooms = new InMemoryRoomRepository;

    (new RegisterRoom($rooms))->handle(new RegisterRoomCommand('A', 6, '20.00'));

    $room = $rooms->find(RoomId::fromString('A'));

    expect($room?->capacity()->value())->toBe(6)
        ->and($room?->hourlyRate()->toString())->toBe('20.00');
});

it('rejects a duplicate room id (D37, D54)', function (): void {
    $registerRoom = new RegisterRoom(new InMemoryRoomRepository);
    $registerRoom->handle(new RegisterRoomCommand('A', 6, '20.00'));

    $registerRoom->handle(new RegisterRoomCommand('A', 4, '10.00'));
})->throws(RoomAlreadyExists::class);

it('rejects invalid room data (D38)', function (string $id, int $capacity, string $rate): void {
    (new RegisterRoom(new InMemoryRoomRepository))->handle(new RegisterRoomCommand($id, $capacity, $rate));
})->throws(InvalidArgumentException::class)->with([
    'blank id' => ['', 6, '20.00'],
    'zero capacity' => ['A', 0, '20.00'],
    'malformed rate' => ['A', 6, '20'],
    'zero rate' => ['A', 6, '0.00'],
]);
