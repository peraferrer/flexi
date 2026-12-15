<?php

declare(strict_types=1);

use App\Api;
use Tests\Support\FakeMailer;
use Tests\Support\FakePayFlowClient;

/*
| Smoke tests for step 3 against the App\Api facade, mirroring the Notion spec.
| PayFlow and Mailer are fakes of the assumed clients (D81): no network, no Laravel.
| Booking b1: basic customer, room A at 20.00, 2026-03-10 09:00-11:00 -> 40.00.
*/

beforeEach(function (): void {
    $this->payments = new FakePayFlowClient;
    $this->mailer = new FakeMailer;
    $this->api = Api::create(['payments' => $this->payments, 'mailer' => $this->mailer]);
    $this->api->addRoom('A', 6, '20.00');
    $this->api->addCustomer('basic1', 'basic');
    $this->api->addCustomer('ent1', 'enterprise');
    $this->api->book('b1', 'A', 'basic1', '2026-03-10 09:00', '2026-03-10 11:00', 2);
});

describe('pay()', function (): void {
    it('spec: pays through PayFlow and shows the booking as paid with its transaction', function (): void {
        expect($this->api->pay('b1'))->toBe(['ok' => true, 'status' => 'paid', 'transaction' => 'txn_1'])
            ->and($this->api->booking('b1'))->toBe([
                'room' => 'A',
                'customer' => 'basic1',
                'start' => '2026-03-10 09:00',
                'end' => '2026-03-10 11:00',
                'people' => 2,
                'status' => 'paid',
                'price' => '40.00',
                'transaction' => 'txn_1',
            ])
            ->and($this->payments->calls)->toBe([['amount' => '40.00', 'idempotencyKey' => 'b1#1']]);
    });

    it('spec: paying a paid booking returns the same result without charging again', function (): void {
        $first = $this->api->pay('b1');

        expect($this->api->pay('b1'))->toBe($first)
            ->and($this->payments->calls)->toHaveCount(1);
    });

    it('spec: marks a 0.00 booking (included hours) paid without calling PayFlow', function (): void {
        $this->api->book('e1', 'A', 'ent1', '2026-03-11 09:00', '2026-03-11 11:00', 2);

        expect($this->api->pay('e1'))->toBe(['ok' => true, 'status' => 'paid', 'transaction' => null])
            ->and($this->api->booking('e1'))->toMatchArray(['status' => 'paid', 'price' => '0.00', 'transaction' => null])
            ->and($this->payments->calls)->toBe([]);
    });

    it('spec: reports booking_not_found for unknown or blank ids', function (string $id): void {
        expect($this->api->pay($id))->toBe(['ok' => false, 'error' => 'booking_not_found']);
    })->with(['unknown' => ['b9'], 'blank' => ['']]);

    it('spec: reports invalid_state for a cancelled booking, without calling PayFlow', function (): void {
        $this->api->cancel('b1', '2026-03-01 09:00');

        expect($this->api->pay('b1'))->toBe(['ok' => false, 'error' => 'invalid_state'])
            ->and($this->payments->calls)->toBe([]);
    });

    it('spec: keeps the booking confirmed and retryable when PayFlow rejects or times out', function (string $outcome, string $error, array $keys): void {
        $this->payments->{$outcome}();

        expect($this->api->pay('b1'))->toBe(['ok' => false, 'error' => $error])
            ->and($this->api->booking('b1'))->toMatchArray(['status' => 'confirmed'])
            ->and($this->api->booking('b1'))->not->toHaveKey('transaction')
            ->and($this->api->pay('b1'))->toBe(['ok' => true, 'status' => 'paid', 'transaction' => 'txn_1'])
            ->and(array_column($this->payments->calls, 'idempotencyKey'))->toBe($keys);
    })->with([
        'rejected: new key on retry (D90)' => ['rejectNext', 'payment_rejected', ['b1#1', 'b1#2']],
        'timeout: same key on retry (D88)' => ['timeoutNext', 'payment_unavailable', ['b1#1', 'b1#1']],
    ]);

    it('answers payment_unavailable, not an exception, when PayFlow approves without a transaction (D91)', function (): void {
        $this->payments->approveWithoutIdNext();

        expect($this->api->pay('b1'))->toBe(['ok' => false, 'error' => 'payment_unavailable'])
            ->and($this->api->booking('b1'))->toMatchArray(['status' => 'confirmed']);
    });

    it('shows a payment to verify after an uncertain outcome, even if the booking is then cancelled (D91, D94)', function (): void {
        $this->payments->timeoutAfterChargingNext();

        expect($this->api->pay('b1'))->toBe(['ok' => false, 'error' => 'payment_unavailable'])
            ->and($this->api->booking('b1'))->toMatchArray(['status' => 'confirmed', 'payment' => 'to_verify'])
            ->and($this->api->cancel('b1', '2026-03-01 09:00'))->toBe(['ok' => true, 'fee' => '0.00'])
            ->and($this->api->booking('b1'))->toMatchArray(['status' => 'cancelled', 'fee' => '0.00', 'payment' => 'to_verify']);
    });

    it('clears the payment to verify once a retry settles it', function (): void {
        $this->payments->timeoutNext();
        $this->api->pay('b1');
        $this->api->pay('b1');

        expect($this->api->booking('b1'))->toMatchArray(['status' => 'paid'])
            ->and($this->api->booking('b1'))->not->toHaveKey('payment');
    });

    it('does not charge twice when a timeout hid a successful charge (D88)', function (): void {
        $this->payments->timeoutAfterChargingNext();

        expect($this->api->pay('b1'))->toBe(['ok' => false, 'error' => 'payment_unavailable'])
            ->and($this->api->pay('b1'))->toBe(['ok' => true, 'status' => 'paid', 'transaction' => 'txn_1'])
            ->and($this->payments->charged())->toBe(1);
    });
});

describe('paid bookings', function (): void {
    it('spec: can be cancelled with step 2 rules, keeping the transaction (D82)', function (): void {
        $this->api->pay('b1');

        expect($this->api->cancel('b1', '2026-03-09 10:00'))->toBe(['ok' => true, 'fee' => '20.00'])
            ->and($this->api->booking('b1'))->toMatchArray(['status' => 'cancelled', 'price' => '40.00', 'transaction' => 'txn_1', 'fee' => '20.00'])
            ->and($this->api->pay('b1'))->toBe(['ok' => false, 'error' => 'invalid_state']);
    });

    it('keep their slot', function (): void {
        $this->api->pay('b1');

        expect($this->api->book('b2', 'A', 'basic1', '2026-03-10 10:00', '2026-03-10 12:00', 2))
            ->toBe(['ok' => false, 'error' => 'overlap']);
    });

    it('do not change how unpaid bookings look', function (): void {
        expect($this->api->booking('b1'))->not->toHaveKey('transaction')
            ->and($this->api->booking('b1'))->not->toHaveKey('payment');
    });
});

describe('notifications', function (): void {
    it('spec: pay and cancel only queue notices and answer even with Mailer down', function (): void {
        $this->mailer->down();
        $this->api->book('b2', 'A', 'basic1', '2026-03-12 09:00', '2026-03-12 10:00', 2);

        expect($this->api->pay('b1'))->toMatchArray(['ok' => true])
            ->and($this->api->cancel('b2', '2026-03-01 09:00'))->toBe(['ok' => true, 'fee' => '0.00'])
            ->and($this->mailer->sent)->toBe([])
            ->and($this->api->flushNotifications())->toBe(0);
    });

    it('spec: flushNotifications delivers pending notices in order and returns how many', function (): void {
        $this->api->pay('b1');
        $this->api->cancel('b1', '2026-03-09 10:00');

        expect($this->mailer->sent)->toBe([])
            ->and($this->api->flushNotifications())->toBe(2)
            ->and($this->mailer->sent)->toBe([
                ['template' => 'booking_paid', 'data' => ['booking' => 'b1', 'amount' => '40.00']],
                ['template' => 'booking_cancelled', 'data' => ['booking' => 'b1', 'fee' => '20.00']],
            ]);
    });

    it('spec: keeps a failed notice pending for the next flush and goes on with the rest', function (): void {
        $this->api->book('b2', 'A', 'basic1', '2026-03-12 09:00', '2026-03-12 10:00', 2);
        $this->api->pay('b1');
        $this->api->pay('b2');

        $this->mailer->failFor('b1');

        expect($this->api->flushNotifications())->toBe(1)
            ->and(array_column(array_column($this->mailer->sent, 'data'), 'booking'))->toBe(['b2']);

        $this->mailer->up();

        expect($this->api->flushNotifications())->toBe(1)
            ->and(array_column(array_column($this->mailer->sent, 'data'), 'booking'))->toBe(['b2', 'b1']);
    });

    it('spec: never sends a delivered notice again', function (): void {
        $this->api->pay('b1');
        $this->api->flushNotifications();

        expect($this->api->flushNotifications())->toBe(0)
            ->and($this->mailer->sent)->toHaveCount(1);
    });

    it('notifies every cancellation and every payment, including 0.00 (D84, D85)', function (): void {
        $this->api->book('e1', 'A', 'ent1', '2026-03-11 09:00', '2026-03-11 11:00', 2);
        $this->api->pay('e1');
        $this->api->cancel('b1', '2026-03-01 09:00');
        $this->api->flushNotifications();

        expect($this->mailer->sent)->toBe([
            ['template' => 'booking_paid', 'data' => ['booking' => 'e1', 'amount' => '0.00']],
            ['template' => 'booking_cancelled', 'data' => ['booking' => 'b1', 'fee' => '0.00']],
        ]);
    });

    it('does not notify failed or repeated payments', function (): void {
        $this->payments->rejectNext();
        $this->api->pay('b1');
        $this->api->pay('b1');
        $this->api->pay('b1');

        expect($this->api->flushNotifications())->toBe(1);
    });
});

describe('Api::create() with step 3 dependencies (D83)', function (): void {
    it('still works without them for steps 1 and 2, and pays 0.00 without PayFlow', function (): void {
        $api = Api::create();
        $api->addRoom('A', 6, '20.00');
        $api->addCustomer('ent1', 'enterprise');
        $api->book('e1', 'A', 'ent1', '2026-03-11 09:00', '2026-03-11 11:00', 2);

        expect($api->pay('e1'))->toBe(['ok' => true, 'status' => 'paid', 'transaction' => null]);
    });

    it('fails loudly when a payment needs PayFlow and it was not given', function (): void {
        $api = Api::create(['mailer' => new FakeMailer]);
        $api->addRoom('A', 6, '20.00');
        $api->addCustomer('basic1', 'basic');
        $api->book('b1', 'A', 'basic1', '2026-03-10 09:00', '2026-03-10 11:00', 2);

        $api->pay('b1');
    })->throws(LogicException::class, 'payments');

    it('fails loudly when flushing pending notices without a mailer', function (): void {
        $api = Api::create(['payments' => new FakePayFlowClient]);
        $api->addRoom('A', 6, '20.00');
        $api->addCustomer('basic1', 'basic');
        $api->book('b1', 'A', 'basic1', '2026-03-10 09:00', '2026-03-10 11:00', 2);
        $api->pay('b1');

        expect(Api::create()->flushNotifications())->toBe(0);

        $api->flushNotifications();
    })->throws(LogicException::class, 'mailer');

    it('rejects dependencies of the wrong type', function (string $key): void {
        Api::create([$key => new stdClass]);
    })->throws(InvalidArgumentException::class)->with(['payments', 'mailer']);
});
