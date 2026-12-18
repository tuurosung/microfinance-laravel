<?php

declare(strict_types=1);

namespace App\Domain\Accounts\Http\Requests;

use App\Domain\Accounts\DTOs\OpenAccountData;
use App\Domain\Accounts\Enums\AccountMandateEnum;
use App\Domain\Accounts\Enums\AccountTypeEnum;
use App\Services\PesewasToCedis;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccountRequest extends FormRequest
{
    /**
     * No roles or policies exist yet: any logged-in user may open an account.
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
            'account_type' => ['required', 'string', 'max:15', Rule::enum(AccountTypeEnum::class)],
            'cif_id' => ['required', 'string', Rule::exists('cifs', 'cif_id')],
            // Display-only: the account is named after its primary CIF and has no name column.
            'account_name' => ['required', 'string', 'max:100'],
            // Entered in cedis; converted to pesewas once, in toData().
            'minimum_balance' => ['required', 'decimal:0,2', 'min:0'],
            'mandate_type' => ['required', 'string', 'max:15', Rule::enum(AccountMandateEnum::class)],
        ];
    }


    public function toData(): OpenAccountData
    {
        return new OpenAccountData(
            cifId: $this->string('cif_id')->value(),
            accountType: $this->enum('account_type', AccountTypeEnum::class),
            mandateType: $this->enum('mandate_type', AccountMandateEnum::class),
            minimumBalancePesewas: PesewasToCedis::parseCedis($this->string('minimum_balance')->value()),
            openedBy: (int) $this->user()->id,
        );
    }
}
