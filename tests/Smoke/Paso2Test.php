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
