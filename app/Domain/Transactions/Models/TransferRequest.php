<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Models;

use App\Domain\Accounts\Models\Account;
use App\Domain\Transactions\Enums\TransferRequestStatusEnum;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per transfer attempt that passed the guards, whether it posted at
 * once or waited for a checker: a single audit surface for transfers.
 */
#[Fillable([
    'reference',
    'debit_account_id',
    'credit_account_id',
    'amount_pesewas',
    'narration',
    'idempotency_key',
    'status',
    'maker_id',
    'checker_id',
    'decided_at',
    'rejection_reason',
    'ledger_reference',
])]
class TransferRequest extends Model
{
    protected function casts(): array
    {
        return [
            'amount_pesewas' => 'integer',
            'maker_id' => 'integer',
            'checker_id' => 'integer',
            'status' => TransferRequestStatusEnum::class,
            'decided_at' => 'datetime',
        ];
    }


    public function getRouteKeyName(): string
    {
        return 'reference';
    }


    #[Scope]
    protected function pendingApproval(Builder $query): Builder
    {
        return $query->where('status', TransferRequestStatusEnum::PendingApproval);
    }


    public function sourceAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'debit_account_id', 'account_id');
    }


    public function destinationAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'credit_account_id', 'account_id');
    }


    public function maker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'maker_id');
    }


    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checker_id');
    }
}
