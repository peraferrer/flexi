<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Domain\Booking\Exception\InvalidTime;
use DateTimeImmutable;
use DateTimeZone;

/**
 * A bookable time range on a single day, as a half-open interval [start, end).
 *
 * Owns every time rule of the spec (D49): strict "Y-m-d H:i" format, same day,
 * :00/:30 boundaries, 1 to 8 hours, between 08:00 and 20:00. Times are wall-clock
 * values anchored to UTC so there are no DST jumps (D48).
 */
final readonly class TimeSlot
{
    private const string FORMAT = 'Y-m-d H:i';

    private const int OPENS_AT_MINUTE = 8 * 60;

    private const int CLOSES_AT_MINUTE = 20 * 60;

    private const int MIN_MINUTES = 60;

    private const int MAX_MINUTES = 8 * 60;

    private const int GRANULARITY_MINUTES = 30;

    private function __construct(
        private DateTimeImmutable $start,
        private DateTimeImmutable $end,
    ) {}

    /**
     * @throws InvalidTime
     */
    public static function fromStrings(string $start, string $end): self
    {
        $startAt = self::parse($start);
        $endAt = self::parse($end);

        if ($startAt->format('Y-m-d') !== $endAt->format('Y-m-d')) {
            throw InvalidTime::because('start and end must be on the same day');
        }

        $startMinute = self::minuteOfDay($startAt);
        $endMinute = self::minuteOfDay($endAt);

        if ($startMinute % self::GRANULARITY_MINUTES !== 0 || $endMinute % self::GRANULARITY_MINUTES !== 0) {
            throw InvalidTime::because('times must be on the hour or half hour');
        }

        if ($startMinute < self::OPENS_AT_MINUTE || $endMinute > self::CLOSES_AT_MINUTE) {
            throw InvalidTime::because('bookings must be between 08:00 and 20:00');
        }

        $duration = $endMinute - $startMinute;

        if ($duration < self::MIN_MINUTES || $duration > self::MAX_MINUTES) {
            throw InvalidTime::because('duration must be between 1 and 8 hours, with the end after the start');
        }

        return new self($startAt, $endAt);
    }

    public function start(): DateTimeImmutable
    {
        return $this->start;
    }

    public function end(): DateTimeImmutable
    {
        return $this->end;
    }

    public function startString(): string
    {
        return $this->start->format(self::FORMAT);
    }

    public function endString(): string
    {
        return $this->end->format(self::FORMAT);
    }

    /**
     * Duration in half hours, the unit used for pricing (half hours count).
     */
    public function halfHours(): int
    {
        return intdiv(self::minuteOfDay($this->end) - self::minuteOfDay($this->start), self::GRANULARITY_MINUTES);
    }

    /**
     * Half-open intervals: a slot ending at 11:00 does not overlap one starting at 11:00.
     */
    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $other->start < $this->end;
    }

    private static function parse(string $value): DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('!'.self::FORMAT, $value, new DateTimeZone('UTC'));

        // Round-trip check rejects overflowing dates (2026-02-30) and loose formats (9:00).
        if ($parsed === false || $parsed->format(self::FORMAT) !== $value) {
            throw InvalidTime::because("\"{$value}\" is not a valid date in the format YYYY-MM-DD HH:MM");
        }

        return $parsed;
    }

    private static function minuteOfDay(DateTimeImmutable $at): int
    {
        return (int) $at->format('G') * 60 + (int) $at->format('i');
    }
}
