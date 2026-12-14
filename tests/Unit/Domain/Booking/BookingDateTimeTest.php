<?php

declare(strict_types=1);

use App\Domain\Booking\BookingDateTime;
use App\Domain\Booking\Exception\InvalidTime;

it('parses the strict YYYY-MM-DD HH:MM format in UTC, any hour and minute (D74)', function (string $value): void {
    $parsed = BookingDateTime::parse($value);

    expect($parsed->format('Y-m-d H:i'))->toBe($value)
        ->and($parsed->getTimezone()->getName())->toBe('UTC');
})->with(['2026-03-02 09:00', '2026-03-01 23:59', '2026-03-02 00:07']);

it('rejects malformed or impossible dates', function (string $value): void {
    BookingDateTime::parse($value);
})->throws(InvalidTime::class)->with([
    'empty' => [''],
    'loose hour' => ['2026-03-02 9:00'],
    'seconds' => ['2026-03-02 09:00:00'],
    'overflowing day' => ['2026-02-30 09:00'],
    'trailing newline' => ["2026-03-02 09:00\n"],
    'iso T separator' => ['2026-03-02T09:00'],
]);
