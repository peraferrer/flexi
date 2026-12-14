<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exception;

/**
 * A business error code exposed through App\Api.
 *
 * Each module owns an enum implementing this interface (BookingError, CustomerError,
 * RoomError, …), so adding a module never modifies the others (D51, Open/Closed).
 */
interface ErrorCode
{
    public function code(): string;
}
