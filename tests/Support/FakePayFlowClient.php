<?php

declare(strict_types=1);

namespace Tests\Support;

use Override;
use PayFlow\ChargeResult;
use PayFlow\PayFlowClient;
use PayFlow\TimeoutException;

/**
 * In-memory PayFlow for tests, following the assumed contract (D81): approves with txn_<n>
 * unless an outcome is scripted, and honours idempotency keys like the real gateway would:
 * a key already answered (approved or rejected) gets the same answer again.
 */
final class FakePayFlowClient implements PayFlowClient
{
    /** @var list<array{amount: string, idempotencyKey: string}> */
    public array $calls = [];

    /** @var array<string, ChargeResult> results by idempotency key */
    private array $results = [];

    /** @var list<'reject'|'timeout'|'timeout_after_charging'|'approve_without_id'> */
    private array $outcomes = [];

    private int $transactions = 0;

    public function rejectNext(): self
    {
        $this->outcomes[] = 'reject';

        return $this;
    }

    public function timeoutNext(): self
    {
        $this->outcomes[] = 'timeout';

        return $this;
    }

    /**
     * Charges but does not answer in time: the case idempotency keys exist for (D88).
     */
    public function timeoutAfterChargingNext(): self
    {
        $this->outcomes[] = 'timeout_after_charging';

        return $this;
    }

    public function approveWithoutIdNext(): self
    {
        $this->outcomes[] = 'approve_without_id';

        return $this;
    }

    /**
     * Charges that actually took money.
     */
    public function charged(): int
    {
        return $this->transactions;
    }

    #[Override]
    public function charge(string $amount, string $idempotencyKey): ChargeResult
    {
        $this->calls[] = ['amount' => $amount, 'idempotencyKey' => $idempotencyKey];

        return $this->results[$idempotencyKey] ?? match (array_shift($this->outcomes)) {
            'reject' => $this->results[$idempotencyKey] = new ChargeResult(approved: false),
            'timeout' => throw new TimeoutException('PayFlow did not answer in time.'),
            'timeout_after_charging' => $this->timeoutAfter($this->approve($idempotencyKey)),
            'approve_without_id' => new ChargeResult(approved: true),
            null => $this->approve($idempotencyKey),
        };
    }

    private function approve(string $idempotencyKey): ChargeResult
    {
        return $this->results[$idempotencyKey] = new ChargeResult(true, 'txn_'.++$this->transactions);
    }

    private function timeoutAfter(ChargeResult $charged): never
    {
        throw new TimeoutException(sprintf('PayFlow did not answer in time (charged %s).', $charged->transactionId));
    }
}
