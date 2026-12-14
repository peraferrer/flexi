<?php

declare(strict_types=1);

namespace App\Application\Room;

use App\Domain\Room\Capacity;
use App\Domain\Room\Exception\RoomAlreadyExists;
use App\Domain\Room\Room;
use App\Domain\Room\RoomId;
use App\Domain\Room\RoomRepository;
use App\Domain\Shared\Money;
use InvalidArgumentException;

final readonly class RegisterRoom
{
    public function __construct(private RoomRepository $rooms) {}

    /**
     * @throws RoomAlreadyExists
     * @throws InvalidArgumentException when capacity or rate are invalid (D38)
     */
    public function handle(RegisterRoomCommand $command): void
    {
        $id = RoomId::fromString($command->roomId);

        if ($this->rooms->find($id) instanceof Room) {
            throw RoomAlreadyExists::withId($id);
        }

        $this->rooms->save(Room::register(
            $id,
            Capacity::of($command->capacity),
            Money::fromString($command->hourlyRate),
        ));
    }
}
