<?php

declare(strict_types=1);

use App\Api;
use App\Domain\Room\Exception\RoomAlreadyExists;

/*
| Smoke tests for step 1 against the App\Api facade, mirroring the Notion spec.
| They do not boot Laravel: Api does not depend on the framework (D27, D65).
*/

beforeEach(function (): void {
    $this->api = Api::create();
    $this->api->addRoom('A', 6, '20.00');
    $this->api->addCustomer('c1', 'basic');
});

describe('spec examples (room A, capacity 6, rate 20.00)', function (): void {
    it('replays the Notion table in order', function (): void {
        expect($this->api->book('b1', 'A', 'c1', '2026-03-02 09:00', '2026-03-02 11:00', 4))
            ->toBe(['ok' => true, 'price' => '40.00'])
            ->and($this->api->book('b2', 'A', 'c1', '2026-03-02 10:00', '2026-03-02 12:00', 4))
            ->toBe(['ok' => false, 'error' => 'overlap'])
            ->and($this->api->book('b3', 'A', 'c1', '2026-03-02 11:00', '2026-03-02 12:30', 4))
            ->toBe(['ok' => true, 'price' => '30.00'])
            ->and($this->api->book('b4', 'A', 'c1', '2026-03-02 07:30', '2026-03-02 09:00', 4))
            ->toBe(['ok' => false, 'error' => 'invalid_time'])
            ->and($this->api->book('b5', 'A', 'c1', '2026-03-02 09:15', '2026-03-02 10:00', 4))
            ->toBe(['ok' => false, 'error' => 'invalid_time'])
            ->and($this->api->book('b6', 'A', 'c1', '2026-03-02 14:00', '2026-03-02 15:00', 7))
            ->toBe(['ok' => false, 'error' => 'invalid_people']);
    });

    it('rounds half up: rate 1.15 for 1.5 hours costs 1.73', function (): void {
        $this->api->addRoom('B', 4, '1.15');

        expect($this->api->book('b1', 'B', 'c1', '2026-03-02 09:00', '2026-03-02 10:30', 2))
            ->toBe(['ok' => true, 'price' => '1.73']);
    });
});

describe('booking()', function (): void {
    it('returns the booking with the exact spec shape', function (): void {
        $this->api->book('b1', 'A', 'c1', '2026-03-02 09:00', '2026-03-02 11:00', 4);

        expect($this->api->booking('b1'))->toBe([
            'room' => 'A',
            'customer' => 'c1',
            'start' => '2026-03-02 09:00',
            'end' => '2026-03-02 11:00',
            'people' => 4,
            'status' => 'confirmed',
            'price' => '40.00',
        ]);
    });

    it('returns null for unknown and rejected bookings', function (): void {
        $this->api->book('b1', 'A', 'c1', '2026-03-02 09:00', '2026-03-02 11:00', 4);
        $this->api->book('b2', 'A', 'c1', '2026-03-02 10:00', '2026-03-02 12:00', 4);

        expect($this->api->booking('nope'))->toBeNull()
            ->and($this->api->booking('b2'))->toBeNull();
    });
});

describe('book() errors through the facade', function (): void {
    it('reports every error code of the spec', function (array $args, string $error): void {
        $this->api->book('b1', 'A', 'c1', '2026-03-02 09:00', '2026-03-02 11:00', 4);

        expect($this->api->book(...$args))->toBe(['ok' => false, 'error' => $error]);
    })->with([
        'duplicate_id' => [['b1', 'A', 'c1', '2026-03-02 13:00', '2026-03-02 14:00', 2], 'duplicate_id'],
        'room_not_found' => [['b2', 'Z', 'c1', '2026-03-02 13:00', '2026-03-02 14:00', 2], 'room_not_found'],
        'customer_not_found' => [['b2', 'A', 'c9', '2026-03-02 13:00', '2026-03-02 14:00', 2], 'customer_not_found'],
        'invalid_time' => [['b2', 'A', 'c1', '2026-03-02 19:00', '2026-03-02 20:30', 2], 'invalid_time'],
        'invalid_people' => [['b2', 'A', 'c1', '2026-03-02 13:00', '2026-03-02 14:00', 0], 'invalid_people'],
        'overlap' => [['b2', 'A', 'c1', '2026-03-02 10:30', '2026-03-02 11:30', 2], 'overlap'],
    ]);

    it('allows the same slot in another room and contiguous bookings', function (): void {
        $this->api->addRoom('B', 4, '10.00');
        $this->api->book('b1', 'A', 'c1', '2026-03-02 09:00', '2026-03-02 11:00', 4);

        expect($this->api->book('b2', 'B', 'c1', '2026-03-02 09:00', '2026-03-02 11:00', 2)['ok'])->toBeTrue()
            ->and($this->api->book('b3', 'A', 'c1', '2026-03-02 11:00', '2026-03-02 12:00', 2)['ok'])->toBeTrue();
    });
});

describe('book() time rules through the facade (spec rule 3: invalid_time)', function (): void {
    it('accepts every valid slot of the spec', function (string $start, string $end, string $price): void {
        expect($this->api->book('b1', 'A', 'c1', $start, $end, 2))->toBe(['ok' => true, 'price' => $price]);
    })->with([
        'opens at 08:00, 1 h minimum' => ['2026-03-02 08:00', '2026-03-02 09:00', '20.00'],
        'may end exactly at 20:00' => ['2026-03-02 19:00', '2026-03-02 20:00', '20.00'],
        '8 h maximum' => ['2026-03-02 08:00', '2026-03-02 16:00', '160.00'],
        'half hours count (:30 start and end)' => ['2026-03-02 08:30', '2026-03-02 10:00', '30.00'],
    ]);

    it('rejects every invalid slot of the spec', function (string $start, string $end): void {
        expect($this->api->book('b1', 'A', 'c1', $start, $end, 2))->toBe(['ok' => false, 'error' => 'invalid_time']);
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
        'wrong format (single digits)' => ['2026-3-2 9:00', '2026-3-2 10:00'],
        'wrong format (seconds)' => ['2026-03-02 09:00:00', '2026-03-02 10:00:00'],
        'not a date' => ['tomorrow', 'later'],
    ]);
});

describe('book() error order through the facade (spec: first error that applies)', function (): void {
    it('returns the first error in spec order when several apply', function (array $args, string $error): void {
        $this->api->book('b1', 'A', 'c1', '2026-03-02 09:00', '2026-03-02 11:00', 4);

        expect($this->api->book(...$args))->toBe(['ok' => false, 'error' => $error]);
    })->with([
        'duplicate_id before everything else' => [['b1', 'Z', 'c9', 'bad', 'bad', 0], 'duplicate_id'],
        'room_not_found before customer_not_found' => [['b2', 'Z', 'c9', 'bad', 'bad', 0], 'room_not_found'],
        'customer_not_found before invalid_time' => [['b2', 'A', 'c9', 'bad', 'bad', 0], 'customer_not_found'],
        'invalid_time before invalid_people' => [['b2', 'A', 'c1', '2026-03-02 07:30', '2026-03-02 09:00', 99], 'invalid_time'],
        'invalid_people before overlap' => [['b2', 'A', 'c1', '2026-03-02 09:00', '2026-03-02 11:00', 99], 'invalid_people'],
    ]);
});

describe('addCustomer()', function (): void {
    it('registers customers on every offered plan', function (string $plan): void {
        expect($this->api->addCustomer('new', $plan))->toBe(['ok' => true]);
    })->with(['basic', 'pro', 'enterprise']);

    it('rejects unknown plans and duplicate ids', function (): void {
        expect($this->api->addCustomer('c2', 'gold'))->toBe(['ok' => false, 'error' => 'unknown_plan'])
            ->and($this->api->addCustomer('c3', ''))->toBe(['ok' => false, 'error' => 'unknown_plan'])
            ->and($this->api->addCustomer('c1', 'pro'))->toBe(['ok' => false, 'error' => 'duplicate_id']);
    });
});

describe('addRoom()', function (): void {
    it('throws on a duplicate room id, as it has no error channel (D54)', function (): void {
        $this->api->addRoom('A', 4, '10.00');
    })->throws(RoomAlreadyExists::class);

    it('throws on invalid room data (D38)', function (): void {
        $this->api->addRoom('C', 0, '10.00');
    })->throws(InvalidArgumentException::class);

    it('throws InvalidArgumentException, not TypeError, on absurd rates (review #2)', function (): void {
        $this->api->addRoom('X', 2, '999999999999999999.00');
    })->throws(InvalidArgumentException::class);

    it('books the largest accepted rate for 8 hours (review #2)', function (): void {
        $this->api->addRoom('X', 2, '999999999999.99');

        expect($this->api->book('b1', 'X', 'c1', '2026-03-02 08:00', '2026-03-02 16:00', 1))
            ->toBe(['ok' => true, 'price' => '7999999999999.92']);
    });
});

describe('corrupt input (D62)', function (): void {
    it('throws on blank customer or booking ids', function (callable $call): void {
        $call($this->api);
    })->throws(InvalidArgumentException::class)->with([
        'blank customer id' => [fn (Api $api): array => $api->addCustomer('', 'basic')],
        'blank booking id' => [fn (Api $api): array => $api->book('', 'A', 'c1', '2026-03-02 09:00', '2026-03-02 10:00', 1)],
    ]);
});

describe('Api::create()', function (): void {
    it('builds independent instances', function (): void {
        expect(Api::create()->booking('b1'))->toBeNull();
    });

    it('rejects unknown dependencies (D64)', function (): void {
        Api::create(['payment' => new stdClass]);
    })->throws(InvalidArgumentException::class, 'payment');
});
