<?php

declare(strict_types=1);

namespace App\Domain\Accounts\Contracts;

use App\Domain\Accounts\Enums\AccountTypeEnum;

interface AccountNumberGeneratorInterface
{
    /**
     * Next sequential account number for the branch and type pair.
     * Must be called inside the transaction that inserts the account.
     */
    public function next(AccountTypeEnum $type, string $branchCode): string;
}
