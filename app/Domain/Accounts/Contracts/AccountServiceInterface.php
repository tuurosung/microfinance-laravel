<?php

declare(strict_types=1);

namespace App\Domain\Accounts\Contracts;

use App\Domain\Accounts\DTOs\OpenAccountData;
use App\Domain\Accounts\Exceptions\AccountException;
use App\Domain\Accounts\Models\Account;
use Illuminate\Database\Eloquent\Collection;

interface AccountServiceInterface
{
    /**
     * @throws AccountException when the type is a system account type
     */
    public function open(OpenAccountData $data): Account;


    /**
     * @return Collection<int, Account>
     */
    public function customerFacingAccounts(): Collection;
}
