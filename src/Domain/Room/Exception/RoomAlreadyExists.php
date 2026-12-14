<?php

declare(strict_types=1);

namespace App\Domain\Room\Exception;

use App\Domain\Room\RoomError;
use App\Domain\Room\RoomId;
use App\Domain\Shared\Exception\DomainRuleViolation;
use App\Domain\Shared\Exception\ErrorCode;
use Override;

final class RoomAlreadyExists extends DomainRuleViolation
{
    public static function withId(RoomId $id): self
    {
        return new self(sprintf('Room "%s" already exists.', $id->toString()));
    }

    #[Override]
    public function errorCode(): ErrorCode
    {
        return RoomError::DuplicateId;
    }
}
