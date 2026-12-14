<?php

declare(strict_types=1);

use App\Api;

/*
| Smoke tests for step 2 against the App\Api facade, mirroring the Notion spec.
| They do not boot Laravel: Api does not depend on the framework (D27, D65).
*/

beforeEach(function (): void {
    $this->api = Api::create();
    $this->api->addRoom('A', 6, '20.00');
    $this->api->addCustomer('basic1', 'basic');
    $this->api->addCustomer('pro1', 'pro');
    $this->api->addCustomer('ent1', 'enterprise');
});

describe('pricing by plan', function (): void {
    it('charges basic the list price', function (): void {
        expect($this->api->book('b1', 'A', 'basic1', '2026-03-02 09:00', '2026-03-02 11:00', 2))
            ->toBe(['ok' => true, 'price' => '40.00']);
    });

    it('spec: gives pro 15 % off, rounding the discount half up (33.30 -> 28.30)', function (): void {
        $this->api->addRoom('P', 4, '22.20');

        expect($this->api->book('b1', 'P', 'pro1', '2026-03-02 09:00', '2026-03-02 10:30', 2))
            ->toBe(['ok' => true, 'price' => '28.30']);
    });

    it('spec: enterprise with 9 h used pays 36.00 for 3 more hours (1 included + 2 at -10 %)', function (): void {
        expect($this->api->book('e1', 'A', 'ent1', '2026-03-02 08:00', '2026-03-02 16:00', 2))
            ->toBe(['ok' => true, 'price' => '0.00'])
            ->and($this->api->book('e2', 'A', 'ent1', '2026-03-03 08:00', '2026-03-03 09:00', 2))
            ->toBe(['ok' => true, 'price' => '0.00'])
            ->and($this->api->book('e3', 'A', 'ent1', '2026-03-04 09:00', '2026-03-04 12:00', 2))
            ->toBe(['ok' => true, 'price' => '36.00']);
    });

    it('gives enterprise a fresh 10 h allowance in the next month', function (): void {
        $this->api->book('e1', 'A', 'ent1', '2026-03-02 08:00', '2026-03-02 16:00', 2);
        $this->api->book('e2', 'A', 'ent1', '2026-03-03 08:00', '2026-03-03 10:00', 2);

        expect($this->api->book('e3', 'A', 'ent1', '2026-04-01 09:00', '2026-04-01 11:00', 2))
            ->toBe(['ok' => true, 'price' => '0.00']);
    });
});

describe('cancel() fees by plan (booking 2026-03-10 09:00-11:00)', function (): void {
    it('charges the fee of the customer\'s plan depending on the notice', function (string $customer, string $room, string $at, string $fee): void {
        $this->api->addRoom('P', 4, '22.20');
        $this->api->book('b1', $room, $customer, '2026-03-10 09:00', '2026-03-10 11:00', 2);

        expect($this->api->cancel('b1', $at))->toBe(['ok' => true, 'fee' => $fee]);
    })->with([
        'basic: exactly 24 h -> free' => ['basic1', 'A', '2026-03-09 09:00', '0.00'],
        'basic: 23:59 h -> 50 % of 40.00' => ['basic1', 'A', '2026-03-09 09:01', '20.00'],
        'pro: exactly 2 h -> free' => ['pro1', 'A', '2026-03-10 07:00', '0.00'],
        'pro: 1:59 h -> 25 % of 34.00' => ['pro1', 'A', '2026-03-10 07:01', '8.50'],
        'enterprise: a minute before -> free' => ['ent1', 'A', '2026-03-10 08:59', '0.00'],
    ]);

    it('rounds the fee half up on the discounted price: pro 25 % of 37.74 = 9.44', function (): void {
        $this->api->addRoom('P', 4, '22.20');
        $this->api->book('b1', 'P', 'pro1', '2026-03-10 09:00', '2026-03-10 11:00', 2); // 44.40 - 6.66 = 37.74

        expect($this->api->cancel('b1', '2026-03-10 08:00'))->toBe(['ok' => true, 'fee' => '9.44']);
    });
});

describe('cancel() errors', function (): void {
    beforeEach(function (): void {
        $this->api->book('b1', 'A', 'basic1', '2026-03-10 09:00', '2026-03-10 11:00', 2);
    });

    it('returns each spec error code', function (string $id, string $at, string $error): void {
        expect($this->api->cancel($id, $at))->toBe(['ok' => false, 'error' => $error]);
    })->with([
        'unknown booking' => ['b9', '2026-03-09 09:00', 'booking_not_found'],
        'blank booking id' => ['', '2026-03-09 09:00', 'booking_not_found'],
        'malformed moment (D75)' => ['b1', '2026-03-09 9:00', 'invalid_time'],
        'at the start' => ['b1', '2026-03-10 09:00', 'too_late'],
        'after the start' => ['b1', '2026-03-10 12:00', 'too_late'],
    ]);

    it('rejects cancelling twice, before checking the moment', function (): void {
        $this->api->cancel('b1', '2026-03-09 09:00');

        expect($this->api->cancel('b1', '2026-03-09 09:00'))->toBe(['ok' => false, 'error' => 'already_cancelled'])
            ->and($this->api->cancel('b1', 'garbage'))->toBe(['ok' => false, 'error' => 'already_cancelled'])
            ->and($this->api->cancel('b1', '2026-03-10 12:00'))->toBe(['ok' => false, 'error' => 'already_cancelled']);
    });

    it('reports invalid_time before too_late and booking_not_found before invalid_time', function (): void {
        expect($this->api->cancel('b1', '2026-03-10 12:00:00'))->toBe(['ok' => false, 'error' => 'invalid_time'])
            ->and($this->api->cancel('b9', 'garbage'))->toBe(['ok' => false, 'error' => 'booking_not_found']);
    });
});

describe('after cancelling', function (): void {
    it('shows the booking as cancelled with its fee, keeping the original price (D73)', function (): void {
        $this->api->book('b1', 'A', 'basic1', '2026-03-10 09:00', '2026-03-10 11:00', 4);
        $this->api->cancel('b1', '2026-03-10 08:00');

        expect($this->api->booking('b1'))->toBe([
            'room' => 'A',
            'customer' => 'basic1',
            'start' => '2026-03-10 09:00',
            'end' => '2026-03-10 11:00',
            'people' => 4,
            'status' => 'cancelled',
            'price' => '40.00',
            'fee' => '20.00',
        ]);
    });

    it('does not show a fee for confirmed bookings', function (): void {
        $this->api->book('b1', 'A', 'basic1', '2026-03-10 09:00', '2026-03-10 11:00', 4);

        expect($this->api->booking('b1'))->not->toHaveKey('fee')
            ->and($this->api->booking('b1')['status'] ?? null)->toBe('confirmed');
    });

    it('frees the slot: it can be booked again', function (): void {
        $this->api->book('b1', 'A', 'basic1', '2026-03-10 09:00', '2026-03-10 11:00', 2);
        $this->api->cancel('b1', '2026-03-09 09:00');

        expect($this->api->book('b2', 'A', 'pro1', '2026-03-10 09:00', '2026-03-10 11:00', 2))
            ->toBe(['ok' => true, 'price' => '34.00']);
    });

    it('gives enterprise its included hours back without repricing other bookings', function (): void {
        $this->api->book('e1', 'A', 'ent1', '2026-03-02 08:00', '2026-03-02 16:00', 2); // 8 h included
        $this->api->book('e2', 'A', 'ent1', '2026-03-03 08:00', '2026-03-03 09:00', 2); // 9 h included
        $this->api->cancel('e2', '2026-03-01 09:00'); // back to 8 h used

        expect($this->api->book('e3', 'A', 'ent1', '2026-03-04 09:00', '2026-03-04 12:00', 2))
            ->toBe(['ok' => true, 'price' => '18.00']) // 2 h included + 1 h at 20.00 - 10 %
            ->and($this->api->booking('e1')['price'] ?? null)->toBe('0.00');
    });
});
