<?php

declare(strict_types=1);

namespace App\Domain\Accounts\Contracts;

use App\Domain\Accounts\DTOs\OpenAccountData;
use App\Domain\Accounts\Enums\AccountTypeEnum;
use App\Domain\Accounts\Models\Account;
use Illuminate\Database\Eloquent\Collection;

interface AccountRepositoryInterface
{
    public function create(OpenAccountData $data, string $accountNumber, int $glAccountId): Account;


    /**
     * The posting GL that accounts of this type sit under.
     */
    public function glAccountIdFor(AccountTypeEnum $type): int;


    /**
     * @return Collection<int, Account>
     */
    public function customerFacing(): Collection;
}
