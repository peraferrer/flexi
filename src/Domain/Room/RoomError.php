<?php

declare(strict_types=1);

namespace App\Domain\Room;

use App\Domain\Shared\Exception\ErrorCode;
use Override;

/**
 * Error codes owned by the Room module.
 */
enum RoomError: string implements ErrorCode
{
    case DuplicateId = 'duplicate_id';
    case NotFound = 'room_not_found';
    case InvalidPeople = 'invalid_people';

    #[Override]
    public function code(): string
    {
        return $this->value;
    }
}
