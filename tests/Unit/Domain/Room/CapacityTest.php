<?php

declare(strict_types=1);

use App\Domain\Room\Capacity;

it('accepts one or more people', function (int $people): void {
    expect(Capacity::of($people)->value())->toBe($people);
})->with([1, 6, 100]);

it('rejects zero or negative capacity', function (int $people): void {
    Capacity::of($people);
})->with([0, -1])->throws(InvalidArgumentException::class);

it('allows from one person up to its capacity (D55)', function (int $people, bool $allowed): void {
    expect(Capacity::of(6)->allows($people))->toBe($allowed);
})->with([
    'nobody' => [0, false],
    'negative' => [-1, false],
    'one person' => [1, true],
    'spec: 4 people in room A' => [4, true],
    'exactly the capacity' => [6, true],
    'spec: 7 people in room A' => [7, false],
]);

it('allows exactly one person in a single-person room', function (): void {
    expect(Capacity::of(1)->allows(1))->toBeTrue()
        ->and(Capacity::of(1)->allows(2))->toBeFalse();
});
