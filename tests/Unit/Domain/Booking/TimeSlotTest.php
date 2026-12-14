<?php

declare(strict_types=1);

use App\Domain\Booking\BookingError;
use App\Domain\Booking\Exception\InvalidTime;
use App\Domain\Booking\TimeSlot;

function slot(string $start, string $end): TimeSlot
{
    return TimeSlot::fromStrings($start, $end);
}

describe('valid slots', function (): void {
    it('accepts slots within business rules', function (string $start, string $end, int $halfHours): void {
        $slot = slot($start, $end);

        expect($slot->halfHours())->toBe($halfHours)
            ->and($slot->startString())->toBe($start)
            ->and($slot->endString())->toBe($end);
    })->with([
        'spec: 09:00-11:00' => ['2026-03-02 09:00', '2026-03-02 11:00', 4],
        'spec: 11:00-12:30' => ['2026-03-02 11:00', '2026-03-02 12:30', 3],
        'opens at 08:00, minimum 1 h' => ['2026-03-02 08:00', '2026-03-02 09:00', 2],
        'may end exactly at 20:00' => ['2026-03-02 19:00', '2026-03-02 20:00', 2],
        'maximum 8 h' => ['2026-03-02 08:00', '2026-03-02 16:00', 16],
        'half-hour start and end' => ['2026-03-02 08:30', '2026-03-02 10:00', 3],
        'leap day' => ['2028-02-29 10:00', '2028-02-29 11:00', 2],
    ]);

    it('exposes start and end in UTC (D48)', function (): void {
        $slot = slot('2026-03-02 09:00', '2026-03-02 11:00');

        expect($slot->start()->getTimezone()->getName())->toBe('UTC')
            ->and($slot->end()->format('Y-m-d H:i'))->toBe('2026-03-02 11:00');
    });
});

describe('invalid slots', function (): void {
    it('rejects them with invalid_time', function (string $start, string $end): void {
        expect(fn (): TimeSlot => slot($start, $end))
            ->toThrow(InvalidTime::class);
    })->with([
        'spec: starts 07:30, before opening' => ['2026-03-02 07:30', '2026-03-02 09:00'],
        'spec: starts at :15' => ['2026-03-02 09:15', '2026-03-02 10:00'],
        'ends at :45' => ['2026-03-02 09:00', '2026-03-02 10:45'],
        'ends after 20:00' => ['2026-03-02 19:00', '2026-03-02 20:30'],
        'starts at 20:00' => ['2026-03-02 20:00', '2026-03-02 21:00'],
        'shorter than 1 h' => ['2026-03-02 09:00', '2026-03-02 09:30'],
        'longer than 8 h' => ['2026-03-02 08:00', '2026-03-02 16:30'],
        'end equals start' => ['2026-03-02 09:00', '2026-03-02 09:00'],
        'end before start' => ['2026-03-02 11:00', '2026-03-02 09:00'],
        'different days' => ['2026-03-02 18:00', '2026-03-03 09:00'],
        'impossible date' => ['2026-02-30 09:00', '2026-02-30 10:00'],
        'not a leap year' => ['2026-02-29 09:00', '2026-02-29 10:00'],
        'single-digit month and hour' => ['2026-3-2 9:00', '2026-3-2 10:00'],
        'with seconds' => ['2026-03-02 09:00:00', '2026-03-02 10:00:00'],
        'ISO T separator' => ['2026-03-02T09:00', '2026-03-02T10:00'],
        'hour 24' => ['2026-03-02 24:00', '2026-03-02 10:00'],
        'garbage' => ['tomorrow', 'later'],
        'empty' => ['', ''],
        'trailing newline' => ["2026-03-02 09:00\n", '2026-03-02 10:00'],
    ]);

    it('carries the invalid_time code and explains the reason', function (): void {
        try {
            slot('2026-03-02 07:30', '2026-03-02 09:00');
            $this->fail('Expected InvalidTime');
        } catch (InvalidTime $invalidTime) {
            expect($invalidTime->errorCode())->toBe(BookingError::InvalidTime)
                ->and($invalidTime->errorCode()->code())->toBe('invalid_time')
                ->and($invalidTime->getMessage())->toContain('08:00');
        }
    });
});

describe('overlap (half-open interval)', function (): void {
    it('detects overlaps', function (string $start, string $end, bool $overlaps): void {
        $existing = slot('2026-03-02 09:00', '2026-03-02 11:00');

        expect($existing->overlaps(slot($start, $end)))->toBe($overlaps)
            ->and(slot($start, $end)->overlaps($existing))->toBe($overlaps);
    })->with([
        'spec: 10:00-12:00 crosses' => ['2026-03-02 10:00', '2026-03-02 12:00', true],
        'spec: contiguous after (11:00)' => ['2026-03-02 11:00', '2026-03-02 12:30', false],
        'contiguous before (09:00)' => ['2026-03-02 08:00', '2026-03-02 09:00', false],
        'same slot' => ['2026-03-02 09:00', '2026-03-02 11:00', true],
        'contains it' => ['2026-03-02 08:00', '2026-03-02 12:00', true],
        'contained' => ['2026-03-02 09:30', '2026-03-02 10:30', true],
        'starts inside' => ['2026-03-02 10:30', '2026-03-02 12:00', true],
        'same hours, other day' => ['2026-03-03 09:00', '2026-03-03 11:00', false],
    ]);
});
