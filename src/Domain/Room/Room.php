<?php

declare(strict_types=1);

namespace App\Domain\Room;

use App\Domain\Shared\Money;
use InvalidArgumentException;

final readonly class Room
{
    private function __construct(
        private RoomId $id,
        private Capacity $capacity,
        private Money $hourlyRate,
    ) {}

    public static function register(RoomId $id, Capacity $capacity, Money $hourlyRate): self
    {
        if (! $hourlyRate->isPositive()) {
            throw new InvalidArgumentException(sprintf('Room "%s" needs a positive hourly rate.', $id->toString()));
        }

        return new self($id, $capacity, $hourlyRate);
    }

    public function id(): RoomId
    {
        return $this->id;
    }

    public function capacity(): Capacity
    {
        return $this->capacity;
    }

    public function hourlyRate(): Money
    {
        return $this->hourlyRate;
    }

    public function accepts(int $people): bool
    {
        return $this->capacity->allows($people);
    }
}
