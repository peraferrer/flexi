<?php

declare(strict_types=1);

namespace App\Domain\Room;

/**
 * Persistence port for Room (D34, D36). Returns null when absent: deciding whether
 * that is an error belongs to the use case (D56).
 */
interface RoomRepository
{
    public function find(RoomId $id): ?Room;

    public function save(Room $room): void;
}
