<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exception;

use DomainException;

/**
 * Base for every business rule violation (D33, D42). Each concrete violation is a
 * final class that maps to one ErrorCode, owned by its module (D51);
 * App\Api exposes only that code.
 */
abstract class DomainRuleViolation extends DomainException
{
    abstract public function errorCode(): ErrorCode;
}
