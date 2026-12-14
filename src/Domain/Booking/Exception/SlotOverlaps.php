<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exception;

use App\Domain\Booking\BookingError;
use App\Domain\Room\RoomId;
use App\Domain\Shared\Exception\DomainRuleViolation;
use App\Domain\Shared\Exception\ErrorCode;
use Override;

final class SlotOverlaps extends DomainRuleViolation
{
    public static function inRoom(RoomId $room): self
    {
        return new self(sprintf('Room "%s" already has a confirmed booking in that time slot.', $room->toString()));
    }

    #[Override]
    public function errorCode(): ErrorCode
    {
        return BookingError::Overlap;
    }
}
