<?php

declare(strict_types=1);

use App\Domain\Room\Capacity;

it('accepts one or more people', function (int $people): void {
    expect(Capacity::of($people)->value())->toBe($people);
})->with([1, 6, 100]);

it('rejects zero or negative capacity', function (int $people): void {
    Capacity::of($people);
})->with([0, -1])->throws(InvalidArgumentException::class);
