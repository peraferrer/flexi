<?php

declare(strict_types=1);

namespace App\Domain\Room\Exception;

use App\Domain\Room\Capacity;
use App\Domain\Room\RoomError;
use App\Domain\Shared\Exception\DomainRuleViolation;
use App\Domain\Shared\Exception\ErrorCode;
use Override;

final class InvalidPeople extends DomainRuleViolation
{
    public static function forCapacity(int $people, Capacity $capacity): self
    {
        return new self(sprintf('%d people do not fit a room for 1 to %d people.', $people, $capacity->value()));
    }

    #[Override]
    public function errorCode(): ErrorCode
    {
        return RoomError::InvalidPeople;
    }
}
