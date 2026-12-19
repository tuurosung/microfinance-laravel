<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Contracts;

use App\Domain\Accounts\Exceptions\AccountException;
use App\Domain\Transactions\DTOs\TransferData;
use App\Domain\Transactions\Exceptions\TransferException;
use App\Domain\Transactions\Models\TransferRequest;
use Illuminate\Database\Eloquent\Collection;

interface TransferServiceInterface
{
    /**
     * Below the approval threshold the transfer posts at once; at or above it
     * the request waits for a checker. Idempotent on the request's key.
     *
     * @throws TransferException|AccountException when a guard refuses it
     */
    public function request(TransferData $data): TransferRequest;


    /**
     * Checker posts a pending transfer. Status and funds are re-checked under
     * lock, because nothing was held while it waited.
     *
     * @throws TransferException|AccountException
     */
    public function approve(TransferRequest $transfer, int $checkerId): TransferRequest;


    /**
     * @throws TransferException
     */
    public function reject(TransferRequest $transfer, int $checkerId, string $reason): TransferRequest;


    /**
     * @return Collection<int, TransferRequest>
     */
    public function recent(): Collection;


    /**
     * @return Collection<int, TransferRequest>
     */
    public function pendingApproval(): Collection;
}
