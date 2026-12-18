<?php

declare(strict_types=1);

namespace App\Domain\Accounts\DTOs;

use App\Domain\Accounts\Enums\AccountMandateEnum;
use App\Domain\Accounts\Enums\AccountTypeEnum;

final readonly class OpenAccountData
{
    public function __construct(
        public string $cifId,
        public AccountTypeEnum $accountType,
        public AccountMandateEnum $mandateType,
        public int $minimumBalancePesewas,
        public int $openedBy,
    ) {}
}
