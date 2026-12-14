<?php

declare(strict_types=1);

namespace App\Domain\Room;

use App\Domain\Shared\StringIdentifier;

/**
 * Identifies a meeting room.
 */
final readonly class RoomId
{
    use StringIdentifier;
}
