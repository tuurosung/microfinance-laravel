<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Contracts;

use App\Domain\Transactions\DTOs\TransferData;
use App\Domain\Transactions\Enums\TransferRequestStatusEnum;
use App\Domain\Transactions\Models\TransferRequest;
use Illuminate\Database\Eloquent\Collection;

interface TransferRequestRepositoryInterface
{
    public function findByIdempotencyKey(string $idempotencyKey): ?TransferRequest;


    public function create(TransferData $data, TransferRequestStatusEnum $status): TransferRequest;


    public function lockForDecision(TransferRequest $transfer): TransferRequest;


    /**
     * @return Collection<int, TransferRequest>
     */
    public function recent(int $limit): Collection;


    /**
     * @return Collection<int, TransferRequest>
     */
    public function pendingApproval(): Collection;
}
