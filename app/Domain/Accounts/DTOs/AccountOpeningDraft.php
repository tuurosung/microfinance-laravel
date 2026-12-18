<?php

declare(strict_types=1);

namespace App\Domain\Accounts\DTOs;

use App\Domain\Accounts\Enums\AccountMandateEnum;
use App\Domain\Accounts\Enums\AccountTypeEnum;

/**
 * Step one of the multi-step opening flow, held in the cache against the
 * officer's opening session until the CIFs are attached.
 */
final readonly class AccountOpeningDraft
{
    public function __construct(
        public string $accountOpeningSession,
        public AccountTypeEnum $accountType,
        public AccountMandateEnum $mandateType,
        public int $minimumBalancePesewas,
        public int $openingBalancePesewas,
    ) {}


    /**
     * @param  array{account_opening_session: string, account_type: string, mandate_type: string, minimum_balance_pesewas: int, opening_balance_pesewas: int}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            accountOpeningSession: $data['account_opening_session'],
            accountType: AccountTypeEnum::from($data['account_type']),
            mandateType: AccountMandateEnum::from($data['mandate_type']),
            minimumBalancePesewas: $data['minimum_balance_pesewas'],
            openingBalancePesewas: $data['opening_balance_pesewas'],
        );
    }


    /**
     * Scalars only, so the cached payload survives enum or class changes.
     *
     * @return array{account_opening_session: string, account_type: string, mandate_type: string, minimum_balance_pesewas: int, opening_balance_pesewas: int}
     */
    public function toArray(): array
    {
        return [
            'account_opening_session' => $this->accountOpeningSession,
            'account_type' => $this->accountType->value,
            'mandate_type' => $this->mandateType->value,
            'minimum_balance_pesewas' => $this->minimumBalancePesewas,
            'opening_balance_pesewas' => $this->openingBalancePesewas,
        ];
    }
}
