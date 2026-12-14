<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Room\Room;
use App\Domain\Room\RoomId;
use App\Domain\Room\RoomRepository;
use Override;

final class InMemoryRoomRepository implements RoomRepository
{
    /** @var array<string, Room> */
    private array $items = [];

    #[Override]
    public function find(RoomId $id): ?Room
    {
        return $this->items[$id->toString()] ?? null;
    }

    #[Override]
    public function save(Room $room): void
    {
        $this->items[$room->id()->toString()] = $room;
    }
}
