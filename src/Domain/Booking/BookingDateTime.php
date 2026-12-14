<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Domain\Booking\Exception\InvalidTime;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Strict parsing of the spec's "YYYY-MM-DD HH:MM" date times, as wall-clock values
 * anchored to UTC (D48). Shared by TimeSlot and the cancellation moment (D74).
 */
final class BookingDateTime
{
    public const string FORMAT = 'Y-m-d H:i';

    /**
     * @throws InvalidTime
     */
    public static function parse(string $value): DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('!'.self::FORMAT, $value, new DateTimeZone('UTC'));

        // Round-trip check rejects overflowing dates (2026-02-30) and loose formats (9:00).
        if ($parsed === false || $parsed->format(self::FORMAT) !== $value) {
            throw InvalidTime::because("\"{$value}\" is not a valid date in the format YYYY-MM-DD HH:MM");
        }

        return $parsed;
    }
}
