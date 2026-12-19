<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Http\Requests\Transfers;

use App\Domain\Accounts\Models\Account;
use App\Domain\Transactions\DTOs\TransferData;
use App\Domain\Transactions\Models\TransferRequest;
use App\Services\PesewasToCedis;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::inspect('create', TransferRequest::class)->allowed();
    }


    protected function prepareForValidation(): void
    {
        if (is_string($this->input('destination_account_number'))) {
            $this->merge(['destination_account_number' => trim($this->input('destination_account_number'))]);
        }
    }


    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'source_account_id' => ['required', 'uuid', Rule::exists('accounts', 'account_id')->whereNull('deleted_at')],
            'destination_account_number' => ['required', 'string', 'max:50', Rule::exists('accounts', 'account_number')->whereNull('deleted_at')],
            // Entered in cedis; converted to pesewas once, in toData().
            'amount' => ['required', 'decimal:0,2', 'gte:0.01'],
            'narration' => ['nullable', 'string', 'max:255'],
            'idempotency_key' => ['required', 'uuid'],
        ];
    }


    public function after(): array
    {
        return [
            function ($validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->destinationAccountId() === $this->string('source_account_id')->value()) {
                    $validator->errors()->add('destination_account_number', 'The destination must be a different account from the source.');
                }
            },
        ];
    }


    public function toData(): TransferData
    {
        return new TransferData(
            sourceAccountId: $this->string('source_account_id')->value(),
            destinationAccountId: $this->destinationAccountId(),
            amountPesewas: PesewasToCedis::parseCedis($this->string('amount')->value()),
            idempotencyKey: $this->string('idempotency_key')->value(),
            userId: (int) $this->user()->id,
            narration: $this->filled('narration') ? $this->string('narration')->value() : null,
        );
    }


    private function destinationAccountId(): string
    {
        return (string) Account::where('account_number', $this->string('destination_account_number')->value())
            ->value('account_id');
    }
}
