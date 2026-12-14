<?php

declare(strict_types=1);

namespace App\Application\Room;

final readonly class RegisterRoomCommand
{
    public function __construct(
        public string $roomId,
        public int $capacity,
        public string $hourlyRate,
    ) {}
}
