<?php

declare(strict_types=1);

namespace App\Domain\Accounts\Http\Requests;

use App\Domain\Accounts\DTOs\AccountOpeningDraft;
use App\Domain\Accounts\Enums\AccountMandateEnum;
use App\Domain\Accounts\Enums\AccountTypeEnum;
use App\Services\PesewasToCedis;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInitialAccountInformationRequest extends FormRequest
{
    /**
     * No roles or policies exist yet: any logged-in user may start an opening.
     */
    public function authorize(): bool
    {
        return true;
    }


    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'account_opening_session' => ['required', 'string'],
            'account_type' => ['required', 'string', Rule::enum(AccountTypeEnum::class)],
            // Both entered in cedis; converted to pesewas once, in toData().
            'min_balance' => ['required', 'decimal:0,2', 'min:0'],
            'mandate_type' => ['required', 'string', Rule::enum(AccountMandateEnum::class)],
            'opening_balance' => ['required', 'decimal:0,2', 'min:0'],
        ];
    }


    public function toData(): AccountOpeningDraft
    {
        return new AccountOpeningDraft(
            accountOpeningSession: $this->string('account_opening_session')->value(),
            accountType: $this->enum('account_type', AccountTypeEnum::class),
            mandateType: $this->enum('mandate_type', AccountMandateEnum::class),
            minimumBalancePesewas: PesewasToCedis::parseCedis($this->string('min_balance')->value()),
            openingBalancePesewas: PesewasToCedis::parseCedis($this->string('opening_balance')->value()),
        );
    }
}
