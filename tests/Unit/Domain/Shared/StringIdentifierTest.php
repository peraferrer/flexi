<?php

declare(strict_types=1);

use App\Domain\Booking\BookingId;
use App\Domain\Booking\PaymentReference;
use App\Domain\Booking\TransactionId;
use App\Domain\Customer\CustomerId;
use App\Domain\Customer\PlanCode;
use App\Domain\Room\RoomId;

dataset('identifiers', [
    'room id' => [RoomId::class],
    'customer id' => [CustomerId::class],
    'booking id' => [BookingId::class],
    'plan code' => [PlanCode::class],
    'transaction id' => [TransactionId::class],
    'payment reference' => [PaymentReference::class],
]);

it('keeps the exact value it was given', function (string $class): void {
    expect($class::fromString('A')->toString())->toBe('A')
        ->and($class::fromString(' Mixed-Case 1 ')->toString())->toBe(' Mixed-Case 1 ');
})->with('identifiers');

it('rejects an empty value', function (string $class): void {
    $class::fromString('');
})->with('identifiers')->throws(InvalidArgumentException::class);

it('compares by value', function (string $class): void {
    expect($class::fromString('b1')->equals($class::fromString('b1')))->toBeTrue()
        ->and($class::fromString('b1')->equals($class::fromString('b2')))->toBeFalse();
})->with('identifiers');

it('does not normalize values (D46)', function (string $class): void {
    expect($class::fromString('PRO')->equals($class::fromString('pro')))->toBeFalse()
        ->and($class::fromString('a')->equals($class::fromString('a ')))->toBeFalse();
})->with('identifiers');

it('is a distinct type per concept', function (): void {
    RoomId::fromString('A')->equals(CustomerId::fromString('A'));
})->throws(TypeError::class);
