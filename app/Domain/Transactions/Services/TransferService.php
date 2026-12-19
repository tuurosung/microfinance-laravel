<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Services;

use App\Domain\Accounts\Contracts\AccountRepositoryInterface;
use App\Domain\Accounts\Models\Account;
use App\Domain\Shared\Contracts\AuditTrailInterface;
use App\Domain\Accounts\Support\GuardCustomerAccounts;
use App\Domain\Transactions\Contracts\LedgerInterface;
use App\Domain\Transactions\Contracts\TransferRequestRepositoryInterface;
use App\Domain\Transactions\Contracts\TransferServiceInterface;
use App\Domain\Transactions\DTOs\TransferData;
use App\Domain\Transactions\Enums\TransferAuditActionEnum;
use App\Domain\Transactions\Enums\TransferRequestStatusEnum;
use App\Domain\Transactions\Exceptions\TransferException;
use App\Domain\Transactions\Models\TransferRequest;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Internal transfers between two customer accounts.
 *
 * Flow:
 *   request()  lock both accounts → guard → write TransferRequest →
 *              below threshold: post now · at/above: wait for a checker
 *   approve()  lock the request, then both accounts → re-guard → post
 *   reject()   lock the request → record the decision, post nothing
 *
 * Nothing is held while a transfer waits (liens do not exist yet), so
 * approve() repeats every guard under lock; a pending transfer whose funds
 * have since gone is refused, not posted.
 *
 * Every transition writes an audit row inside the same transaction, so a
 * failed audit write rolls the transition back.
 */
final class TransferService implements TransferServiceInterface
{
    use GuardCustomerAccounts;

    private const RECENT_LIMIT = 200;
    private const TRANSACTION_ATTEMPTS = 3;


    public function __construct(
        private readonly LedgerInterface $ledger,
        private readonly TransferRequestRepositoryInterface $transfers,
        private readonly AccountRepositoryInterface $accounts,
        private readonly AuditTrailInterface $audit,
    ) {}


    public function request(TransferData $data): TransferRequest
    {
        $existing = $this->transfers->findByIdempotencyKey($data->idempotencyKey);

        if ($existing !== null) {
            return $this->replay($existing, $data);
        }

        try {
            return DB::transaction(function () use ($data): TransferRequest {
                [$source, $destination] = $this->lockAccounts($data->sourceAccountId, $data->destinationAccountId);

                $this->guardTransferable($source, $destination, $data->amountPesewas);

                $transfer = $this->transfers->create($data, TransferRequestStatusEnum::PendingApproval);

                $this->audit->record($transfer, TransferAuditActionEnum::Requested, $data->userId, to: TransferRequestStatusEnum::PendingApproval);

                if ($this->needsApproval($data->amountPesewas)) {
                    return $transfer;
                }

                return $this->post($transfer, $source, $destination, TransferAuditActionEnum::Posted, $data->userId);
            }, self::TRANSACTION_ATTEMPTS);
        } catch (UniqueConstraintViolationException $e) {
            // A concurrent submit with the same key won the insert.
            $existing = $this->transfers->findByIdempotencyKey($data->idempotencyKey) ?? throw $e;

            return $this->replay($existing, $data);
        }
    }


    public function approve(TransferRequest $transfer, int $checkerId): TransferRequest
    {
        return DB::transaction(function () use ($transfer, $checkerId): TransferRequest {
            $transfer = $this->transfers->lockForDecision($transfer);

            $this->guardPendingApproval($transfer);
            $this->guardDualControl($transfer, $checkerId);

            [$source, $destination] = $this->lockAccounts($transfer->debit_account_id, $transfer->credit_account_id);

            $this->guardTransferable($source, $destination, $transfer->amount_pesewas);

            $transfer->forceFill(['checker_id' => $checkerId, 'decided_at' => now()]);

            return $this->post($transfer, $source, $destination, TransferAuditActionEnum::Approved, $checkerId);
        }, self::TRANSACTION_ATTEMPTS);
    }


    public function reject(TransferRequest $transfer, int $checkerId, string $reason): TransferRequest
    {
        return DB::transaction(function () use ($transfer, $checkerId, $reason): TransferRequest {
            $transfer = $this->transfers->lockForDecision($transfer);

            $this->guardPendingApproval($transfer);
            $this->guardDualControl($transfer, $checkerId);

            $transfer->update([
                'status' => TransferRequestStatusEnum::Rejected,
                'checker_id' => $checkerId,
                'decided_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $this->audit->record(
                $transfer,
                TransferAuditActionEnum::Rejected,
                $checkerId,
                TransferRequestStatusEnum::PendingApproval,
                TransferRequestStatusEnum::Rejected,
                $reason,
            );

            return $transfer;
        }, self::TRANSACTION_ATTEMPTS);
    }


    public function recent(): Collection
    {
        return $this->transfers->recent(self::RECENT_LIMIT);
    }


    public function pendingApproval(): Collection
    {
        return $this->transfers->pendingApproval();
    }


    // ── internals ────────────────────────────────────────────────────────

    /**
     * Ledger key derives from the request, so a retried approval or post can
     * only ever produce one journal entry for this transfer.
     */
    private function post(
        TransferRequest $transfer,
        Account $source,
        Account $destination,
        TransferAuditActionEnum $action,
        int $actorId,
    ): TransferRequest {
        $ledgerReference = $this->ledger->post(JournalEntry::transfer(
            sourceAccountId: $source->account_id,
            destinationAccountId: $destination->account_id,
            amountPesewas: $transfer->amount_pesewas,
            narration: $transfer->narration ?? "Transfer from {$source->account_number} to {$destination->account_number}",
            idempotencyKey: "transfer-{$transfer->reference}",
            userId: $transfer->maker_id,
        ));

        $transfer->fill([
            'status' => TransferRequestStatusEnum::Posted,
            'ledger_reference' => $ledgerReference,
        ])->save();

        $this->audit->record($transfer, $action, $actorId, TransferRequestStatusEnum::PendingApproval, TransferRequestStatusEnum::Posted);

        return $transfer;
    }


    /**
     * Same key, same payload: the original request. Same key, different
     * payload: a conflict, neither a replay nor a new transfer.
     */
    private function replay(TransferRequest $existing, TransferData $data): TransferRequest
    {
        $samePayload = $existing->debit_account_id === $data->sourceAccountId
            && $existing->credit_account_id === $data->destinationAccountId
            && $existing->amount_pesewas === $data->amountPesewas;

        if (! $samePayload) {
            throw TransferException::idempotencyConflict($existing);
        }

        return $existing;
    }


    /**
     * Same lock order as the ledger (AccountRepositoryInterface::lockForPosting),
     * so opposing transfers queue instead of deadlocking.
     *
     * @return array{0: Account, 1: Account} [source, destination]
     */
    private function lockAccounts(string $sourceAccountId, string $destinationAccountId): array
    {
        $locked = $this->accounts->lockForPosting($sourceAccountId, $destinationAccountId);

        return [$locked[$sourceAccountId], $locked[$destinationAccountId]];
    }


    private function guardTransferable(Account $source, Account $destination, int $amountPesewas): void
    {
        if ($source->account_id === $destination->account_id) {
            throw TransferException::sameAccount($source);
        }

        foreach ([$source, $destination] as $account) {
            if ($account->account_type->isSystemAccount()) {
                throw TransferException::systemAccount($account);
            }
        }

        $this->guardWithdrawable($source);
        $this->guardDepositable($destination);

        // Read under the locks above, so no concurrent posting can change it.
        $available = $this->ledger->balances($source)->availableBalancePesewas;

        if ($available - $amountPesewas < $source->minimum_balance_pesewas) {
            throw TransferException::insufficientFunds($source, $available, $amountPesewas);
        }
    }


    private function guardPendingApproval(TransferRequest $transfer): void
    {
        if ($transfer->status !== TransferRequestStatusEnum::PendingApproval) {
            throw TransferException::notPending($transfer);
        }
    }


    private function guardDualControl(TransferRequest $transfer, int $checkerId): void
    {
        if ($transfer->maker_id === $checkerId) {
            throw TransferException::makerCannotDecide($transfer);
        }
    }


    private function needsApproval(int $amountPesewas): bool
    {
        return $amountPesewas >= (int) config('mycro.banking.transfer_approval_threshold_pesewas');
    }
}
